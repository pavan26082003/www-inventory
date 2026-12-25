<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsSignatureModel;

/**
 * Internal ERP e-sign workflow endpoints.
 * PHP 7.4.33 compatible.
 */
class DmsSignatureController extends DmsBaseController
{
    /** @return \CodeIgniter\HTTP\ResponseInterface|mixed */
    public function data()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.esign.evidence.view', 'view_signature_center');
            if ($denied !== null) { return $denied; }
            $model = new DmsSignatureModel();
            return $this->jsonSuccess($model->centerData());
        });
    }

    /** @return \CodeIgniter\HTTP\ResponseInterface|mixed */
    public function saveProfile()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.esign.sign', 'save_signature_profile');
            if ($denied !== null) {
                return $denied;
            }

            $payload = array();
            try { $payload = (array) $this->request->getPost(); } catch (\Throwable $e) { $payload = array(); }
            try { $payload = array_merge($payload, (array) $this->collectPostPayload()); } catch (\Throwable $e) { /* keep POST payload */ }

            $file = null;
            try { $file = $this->request->getFile('signature_file'); } catch (\Throwable $e) { $file = null; }

            // Final direct-save path. This bypasses legacy model/schema constraints that were
            // stopping the signature profile from inserting on existing installations.
            $direct = $this->saveSignatureProfileDirect($payload, $file);
            if (!empty($direct['success'])) {
                return $this->jsonSuccess($direct, 200, 'Signature profile saved.');
            }

            // Fallback to the model so older deployments still get the same error details.
            try {
                $model = new DmsSignatureModel();
                $modelResult = $model->saveSignatureProfile($payload, $file);
                if (!empty($modelResult['success'])) {
                    return $this->jsonSuccess($modelResult, 200, 'Signature profile saved.');
                }
                $message = (string) ($direct['message'] ?? $modelResult['message'] ?? 'Signature profile was not saved.');
                return $this->jsonError($message, 500, array('direct_debug' => $direct, 'model_debug' => $modelResult));
            } catch (\Throwable $e) {
                return $this->jsonError((string) ($direct['message'] ?? ('Signature profile save failed: ' . $e->getMessage())), 500, array('direct_debug' => $direct));
            }
        });
    }

    /** @return \CodeIgniter\HTTP\ResponseInterface|mixed */
    public function requestSignature()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }
        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);
            $denied = $this->requireDmsPermission('dms.esign.send', 'request_signature', $documentId);
            if ($denied !== null) { return $denied; }
            if ($documentId > 0) {
                $docDenied = $this->requireDocumentPermission($documentId, 'manage', 'request_signature');
                if ($docDenied !== null) { return $docDenied; }
            }
            $model = new DmsSignatureModel();
            return $this->respondModelResult($model->requestSignature($payload));
        });
    }

    /** @return \CodeIgniter\HTTP\ResponseInterface|mixed */
    public function pending()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.esign.sign', 'view_pending_signatures');
            if ($denied !== null) { return $denied; }
            $model = new DmsSignatureModel();
            return $this->jsonSuccess(array('requests' => $model->getPendingSignatureRequests(array('for_current_user' => true), 50)));
        });
    }

    /** @return \CodeIgniter\HTTP\ResponseInterface|mixed */
    public function sign()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }
        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);
            $denied = $this->requireDmsPermission('dms.esign.sign', 'sign_document', $documentId);
            if ($denied !== null) { return $denied; }
            if ($documentId > 0) {
                $docDenied = $this->requireDocumentPermission($documentId, 'view', 'sign_document');
                if ($docDenied !== null) { return $docDenied; }
            }
            $model = new DmsSignatureModel();
            return $this->respondModelResult($model->signDocument($payload));
        });
    }

    /**
     * Direct, schema-tolerant signature profile save used by the Settings → E-Sign Evidence page.
     * @param array $payload
     * @param mixed $uploadedFile
     * @return array
     */
    private function saveSignatureProfileDirect(array $payload, $uploadedFile = null)
    {
        try {
            $db = $this->dmsDb();
            $this->ensureSignatureProfileSchemaDirect($db);

            $ctx = $this->userContext();
            $userId = (int) ($ctx['user_id'] ?? 0);
            if ($userId <= 0) {
                return array('success' => false, 'message' => 'Authenticated website user context is required.');
            }

            $signerName = trim((string) ($payload['signer_name'] ?? $payload['user_name'] ?? $ctx['name'] ?? 'Website User'));
            if ($signerName === '') { $signerName = 'Website User'; }
            $signerRole = trim((string) ($payload['signer_role'] ?? $payload['user_role'] ?? $payload['role'] ?? 'Authorized Signer'));
            if ($signerRole === '') { $signerRole = 'Authorized Signer'; }
            $signerEmail = trim((string) ($payload['signer_email'] ?? $payload['user_email'] ?? $payload['email'] ?? ''));
            $signatureText = trim((string) ($payload['typed_signature'] ?? $payload['signature_text'] ?? $signerName));
            if ($signatureText === '') { $signatureText = $signerName; }

            $now = date('Y-m-d H:i:s');
            $signaturePath = '';
            $signatureSvg = $this->typedSignatureSvgDirect($signatureText);
            $fileError = '';

            if ($uploadedFile && method_exists($uploadedFile, 'getError') && (int) $uploadedFile->getError() !== UPLOAD_ERR_NO_FILE) {
                if (method_exists($uploadedFile, 'isValid') && $uploadedFile->isValid()) {
                    $signaturePath = $this->storeUploadedSignatureDirect($uploadedFile, $userId);
                } else {
                    $fileError = method_exists($uploadedFile, 'getErrorString') ? (string) $uploadedFile->getErrorString() : 'Invalid uploaded file.';
                }
            }

            if ($signaturePath === '' && !empty($payload['signature_data_url'])) {
                $signaturePath = $this->storeDataUrlSignatureDirect((string) $payload['signature_data_url'], $userId);
            }

            if ($signaturePath === '') {
                $signaturePath = $this->storeTypedSignatureDirect($signatureSvg, $userId);
            }

            if ($signaturePath === '') {
                // Storage fallback: the visible signature still saves in DB even if the Windows folder is not writable.
                $signaturePath = 'db://signature-profile/user-' . $userId . '/' . substr(hash('sha256', $signatureSvg . $now . mt_rand()), 0, 16);
            }

            $absolute = $this->absolutePathFromRelativeDirect($signaturePath);
            $signatureHash = ($absolute !== '' && is_file($absolute))
                ? hash_file('sha256', $absolute)
                : hash('sha256', $signaturePath . '|' . $signatureSvg . '|' . $signatureText . '|' . $userId);

            $verificationPin = trim((string) ($payload['verification_pin'] ?? ''));
            $verificationPinHash = '';
            if ($verificationPin !== '' && strlen($verificationPin) >= 4) {
                $verificationPinHash = password_hash($verificationPin, PASSWORD_DEFAULT);
            }

            $stampStyle = strtolower(trim((string) ($payload['stamp_style'] ?? $payload['signature_style'] ?? 'name')));
            if (in_array($stampStyle, array('company', 'seal', 'company_stamp'), true)) {
                $stampStyle = 'company_stamp';
            } else {
                $stampStyle = 'name';
            }

            $row = array(
                'user_id' => $userId,
                'signer_id' => $userId,
                'user_name' => $signerName,
                'signer_name' => $signerName,
                'name' => $signerName,
                'user_role' => $signerRole,
                'signer_role' => $signerRole,
                'role' => $signerRole,
                'user_email' => $signerEmail,
                'signer_email' => $signerEmail,
                'email' => $signerEmail,
                'signature_label' => $stampStyle === 'company_stamp' ? 'Company Stamp' : 'Approver Name',
                'signature_image_path' => $signaturePath,
                'signature_path' => $signaturePath,
                'signature_file_path' => $signaturePath,
                'file_path' => $signaturePath,
                'image_path' => $signaturePath,
                'signature_svg' => $signatureSvg,
                'signature_text' => $signatureText,
                'typed_signature' => $signatureText,
                'signature_hash' => $signatureHash,
                'hash_value' => $signatureHash,
                'signature_type' => $stampStyle,
                'signature_method' => $stampStyle === 'company_stamp' ? 'company_stamp' : 'approver_name',
                'verification_method' => 'session_confirmed',
                'verified_at' => $now,
                'verified_by' => $userId,
                'verified_by_name' => (string) ($ctx['name'] ?? 'Website User'),
                'verification_pin_hash' => $verificationPinHash !== '' ? $verificationPinHash : null,
                'is_default' => 1,
                'status' => 'active',
                'created_by' => $userId,
                'created_by_name' => (string) ($ctx['name'] ?? 'Website User'),
                'created_at' => $now,
                'updated_at' => $now,
            );

            $row = $this->fillNotNullSignatureColumnsDirect($db, $row);
            $insertRow = $this->filterColumnsDirect($db, 'dms_signature_profiles', $row);
            if (empty($insertRow)) {
                return array('success' => false, 'message' => 'No writable columns found in dms_signature_profiles.');
            }

            try {
                $db->table('dms_signature_profiles')->where('user_id', $userId)->update($this->filterColumnsDirect($db, 'dms_signature_profiles', array('is_default' => 0, 'updated_at' => $now)));
            } catch (\Throwable $e) { /* non-critical */ }

            $profileId = 0;
            try {
                $db->table('dms_signature_profiles')->insert($insertRow);
                $profileId = (int) $db->insertID();
            } catch (\Throwable $insertError) {
                // If a unique key blocks insert, update the latest profile for this user.
                $existing = array();
                try {
                    $existing = $db->table('dms_signature_profiles')->select('id')->where('user_id', $userId)->orderBy('id', 'DESC')->get()->getRowArray() ?: array();
                } catch (\Throwable $e) { $existing = array(); }
                if (!empty($existing['id'])) {
                    $db->table('dms_signature_profiles')->where('id', (int) $existing['id'])->update($insertRow);
                    $profileId = (int) $existing['id'];
                } else {
                    return array('success' => false, 'message' => 'Database insert failed: ' . $insertError->getMessage());
                }
            }

            if ($profileId <= 0) {
                $latest = $db->table('dms_signature_profiles')->select('id')->where('user_id', $userId)->orderBy('id', 'DESC')->get()->getRowArray() ?: array();
                $profileId = (int) ($latest['id'] ?? 0);
            }

            $this->writeSignatureAuditDirect($db, $profileId, $userId, $signerName, $fileError);

            return array(
                'success' => $profileId > 0,
                'message' => $profileId > 0 ? 'Signature profile saved.' : 'Signature profile insert returned no ID.',
                'profile_id' => $profileId,
                'profile' => $this->readSignatureProfileDirect($db, $userId),
                'storage_path' => $signaturePath,
                'storage_mode' => strpos($signaturePath, 'db://') === 0 ? 'database' : 'file',
                'file_warning' => $fileError,
            );
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Direct signature save failed: ' . $e->getMessage());
        }
    }

    /** @param mixed $db @return void */
    private function ensureSignatureProfileSchemaDirect($db)
    {
        $db->query("CREATE TABLE IF NOT EXISTS dms_signature_profiles (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            user_name VARCHAR(160) NULL,
            user_role VARCHAR(120) NULL,
            user_email VARCHAR(190) NULL,
            signature_image_path TEXT NULL,
            signature_text VARCHAR(255) NULL,
            signature_hash VARCHAR(128) NULL,
            status VARCHAR(40) NOT NULL DEFAULT 'active',
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY idx_dms_sig_user (user_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $columns = array(
            'signer_id' => 'BIGINT UNSIGNED NULL',
            'signer_name' => 'VARCHAR(160) NULL',
            'name' => 'VARCHAR(160) NULL',
            'signer_role' => 'VARCHAR(120) NULL',
            'role' => 'VARCHAR(120) NULL',
            'signer_email' => 'VARCHAR(190) NULL',
            'email' => 'VARCHAR(190) NULL',
            'signature_label' => "VARCHAR(160) NULL DEFAULT 'Default Signature'",
            'signature_path' => 'TEXT NULL',
            'signature_file_path' => 'TEXT NULL',
            'file_path' => 'TEXT NULL',
            'image_path' => 'TEXT NULL',
            'signature_svg' => 'LONGTEXT NULL',
            'typed_signature' => 'VARCHAR(255) NULL',
            'hash_value' => 'VARCHAR(128) NULL',
            'signature_type' => 'VARCHAR(80) NULL',
            'signature_method' => 'VARCHAR(80) NULL',
            'verification_method' => "VARCHAR(80) NULL DEFAULT 'session_confirmed'",
            'verified_at' => 'DATETIME NULL',
            'verified_by' => 'BIGINT UNSIGNED NULL',
            'verified_by_name' => 'VARCHAR(160) NULL',
            'is_default' => 'TINYINT(1) NOT NULL DEFAULT 1',
            'created_by' => 'BIGINT UNSIGNED NULL',
            'created_by_name' => 'VARCHAR(160) NULL',
            'verification_pin_hash' => 'VARCHAR(255) NULL',
        );
        foreach ($columns as $column => $definition) {
            if (!$this->columnExistsDirect($db, 'dms_signature_profiles', $column)) {
                try { $db->query('ALTER TABLE dms_signature_profiles ADD COLUMN `' . $column . '` ' . $definition); } catch (\Throwable $e) { /* keep going */ }
            }
        }
        // Make path/text fields nullable on old schemas so typed fallback can insert.
        foreach (array('signature_image_path', 'signature_path', 'signature_file_path', 'file_path', 'image_path') as $pathColumn) {
            if ($this->columnExistsDirect($db, 'dms_signature_profiles', $pathColumn)) {
                try { $db->query('ALTER TABLE dms_signature_profiles MODIFY COLUMN `' . $pathColumn . '` TEXT NULL'); } catch (\Throwable $e) { /* keep going */ }
            }
        }
    }

    /** @param mixed $db */
    private function columnExistsDirect($db, $table, $column)
    {
        try {
            $row = $db->query("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?", array((string) $table, (string) $column))->getRowArray();
            return (int) ($row['c'] ?? 0) > 0;
        } catch (\Throwable $e) { return false; }
    }

    /** @param mixed $db */
    private function filterColumnsDirect($db, $table, array $row)
    {
        try {
            $result = $db->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?", array((string) $table))->getResultArray();
            $allowed = array();
            foreach ($result as $col) { $allowed[(string) $col['COLUMN_NAME']] = true; }
            $out = array();
            foreach ($row as $key => $value) {
                if (isset($allowed[$key]) && $key !== 'id') { $out[$key] = $value; }
            }
            return $out;
        } catch (\Throwable $e) { return array(); }
    }

    /** @param mixed $db */
    private function fillNotNullSignatureColumnsDirect($db, array $row)
    {
        try {
            $cols = $db->query("SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'dms_signature_profiles'")->getResultArray();
            foreach ($cols as $col) {
                $name = (string) ($col['COLUMN_NAME'] ?? '');
                if ($name === '' || $name === 'id' || stripos((string) ($col['EXTRA'] ?? ''), 'auto_increment') !== false || array_key_exists($name, $row)) { continue; }
                $nullable = strtoupper((string) ($col['IS_NULLABLE'] ?? 'YES')) === 'YES';
                $hasDefault = array_key_exists('COLUMN_DEFAULT', $col) && $col['COLUMN_DEFAULT'] !== null;
                if ($nullable || $hasDefault) { continue; }
                $type = strtolower((string) ($col['DATA_TYPE'] ?? 'varchar'));
                if (strpos($name, 'id') !== false || in_array($type, array('tinyint','smallint','mediumint','int','bigint','decimal','float','double'), true)) { $row[$name] = 0; }
                elseif (strpos($name, 'hash') !== false) { $row[$name] = (string) ($row['signature_hash'] ?? hash('sha256', microtime(true))); }
                elseif (strpos($name, 'name') !== false) { $row[$name] = (string) ($row['user_name'] ?? 'Website User'); }
                elseif (strpos($name, 'role') !== false) { $row[$name] = (string) ($row['user_role'] ?? 'Authorized Signer'); }
                elseif (strpos($name, 'status') !== false) { $row[$name] = 'active'; }
                elseif (strpos($name, '_at') !== false || in_array($type, array('datetime','timestamp','date'), true)) { $row[$name] = date('Y-m-d H:i:s'); }
                else { $row[$name] = ''; }
            }
        } catch (\Throwable $e) { /* keep going */ }
        return $row;
    }

    private function typedSignatureSvgDirect($text)
    {
        $safe = htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
        return '<svg xmlns="http://www.w3.org/2000/svg" width="560" height="160" viewBox="0 0 560 160"><rect width="560" height="160" fill="white" fill-opacity="0"/><text x="18" y="98" font-family="Segoe Script,Brush Script MT,Apple Chancery,cursive,Georgia,serif" font-size="52" font-style="italic" fill="#0f172a">' . $safe . '</text><line x1="18" y1="118" x2="420" y2="118" stroke="#94a3b8" stroke-width="1"/></svg>';
    }

    private function signaturesDirDirect($userId = 0)
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            throw new \RuntimeException('Signature storage requires an authenticated user ID.');
        }
        $brandId = 0;
        try {
            $ctx = method_exists($this, 'userContext') ? (array) $this->userContext() : array();
            $brandId = (int) ($ctx['brand_id'] ?? $ctx['company_id'] ?? 0);
        } catch (\Throwable $e) {
            $brandId = 0;
        }
        if ($brandId <= 0) {
            throw new \RuntimeException('Signature storage requires a valid brand ID under files/user/{userId}/{brand}/DMS/signatures.');
        }
        $base = defined('FCPATH') ? rtrim((string) FCPATH, '\\/') : rtrim(getcwd(), '\\/');
        $dir = $base . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . 'user' . DIRECTORY_SEPARATOR . (int) $userId
            . DIRECTORY_SEPARATOR . $brandId . DIRECTORY_SEPARATOR . 'DMS' . DIRECTORY_SEPARATOR . 'signatures';
        if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
        return $dir;
    }

    private function signatureRelativePrefix($userId)
    {
        $brandId = 0;
        try {
            $ctx = method_exists($this, 'userContext') ? (array) $this->userContext() : array();
            $brandId = (int) ($ctx['brand_id'] ?? $ctx['company_id'] ?? 0);
        } catch (\Throwable $e) {
            $brandId = 0;
        }
        return 'files/user/' . (int) $userId . '/' . max(1, $brandId) . '/DMS/signatures/';
    }

    private function storeUploadedSignatureDirect($file, $userId)
    {
        try {
            $dir = $this->signaturesDirDirect($userId);
            if (!is_dir($dir) || !is_writable($dir)) { return ''; }
            $ext = strtolower((string) ($file->getExtension() ?: 'png'));
            if (!in_array($ext, array('png','jpg','jpeg','webp'), true)) { $ext = 'png'; }
            $name = 'sig_' . (int) $userId . '_' . date('YmdHis') . '_' . substr(hash('sha1', microtime(true) . mt_rand()), 0, 8) . '.' . $ext;
            $file->move($dir, $name, true);
            return $this->signatureRelativePrefix($userId) . $name;
        } catch (\Throwable $e) { return ''; }
    }

    private function storeDataUrlSignatureDirect($dataUrl, $userId)
    {
        try {
            if (strpos($dataUrl, 'base64,') === false) { return ''; }
            $parts = explode('base64,', $dataUrl, 2);
            $binary = base64_decode($parts[1], true);
            if ($binary === false || $binary === '') { return ''; }
            $dir = $this->signaturesDirDirect($userId);
            if (!is_dir($dir) || !is_writable($dir)) { return ''; }
            $name = 'sig_draw_' . (int) $userId . '_' . date('YmdHis') . '_' . substr(hash('sha1', $binary . microtime(true)), 0, 8) . '.png';
            file_put_contents($dir . DIRECTORY_SEPARATOR . $name, $binary);
            return $this->signatureRelativePrefix($userId) . $name;
        } catch (\Throwable $e) { return ''; }
    }

    private function storeTypedSignatureDirect($svg, $userId)
    {
        try {
            $dir = $this->signaturesDirDirect($userId);
            if (!is_dir($dir) || !is_writable($dir)) { return ''; }
            $name = 'sig_typed_' . (int) $userId . '_' . date('YmdHis') . '_' . substr(hash('sha1', $svg . microtime(true)), 0, 8) . '.svg';
            file_put_contents($dir . DIRECTORY_SEPARATOR . $name, $svg);
            return $this->signatureRelativePrefix($userId) . $name;
        } catch (\Throwable $e) { return ''; }
    }

    private function absolutePathFromRelativeDirect($path)
    {
        $path = trim((string) $path);
        if ($path === '' || strpos($path, 'db://') === 0) { return ''; }
        if (preg_match('/^[A-Za-z]:[\\\\\/]/', $path) || strpos($path, '/') === 0) { return $path; }
        $base = defined('FCPATH') ? rtrim((string) FCPATH, '\\/') : rtrim(getcwd(), '\\/');
        return $base . DIRECTORY_SEPARATOR . str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $path);
    }

    /** @param mixed $db */
    private function readSignatureProfileDirect($db, $userId)
    {
        try {
            $row = $db->table('dms_signature_profiles')->where('user_id', (int) $userId)->where('status', 'active')->orderBy('id', 'DESC')->get()->getRowArray() ?: array();
            if (!empty($row['signature_image_path']) && strpos((string) $row['signature_image_path'], 'db://') !== 0) {
                $row['signature_url'] = base_url((string) $row['signature_image_path']);
            }
            return $row;
        } catch (\Throwable $e) { return array(); }
    }

    /** @param mixed $db */
    private function writeSignatureAuditDirect($db, $profileId, $userId, $signerName, $warning = '')
    {
        try {
            if (!$db->tableExists('dms_audit_logs')) { return; }
            $row = array(
                'document_id' => null,
                'user_id' => (int) $userId,
                'user_name' => (string) $signerName,
                'action' => 'signature_profile_saved',
                'description' => 'Signature profile saved for ' . (string) $signerName . ($warning !== '' ? ' Warning: ' . $warning : ''),
                'module_name' => 'DMS',
                'status' => 'Success',
                'created_at' => date('Y-m-d H:i:s'),
            );
            $filtered = $this->filterColumnsDirect($db, 'dms_audit_logs', $row);
            if (!empty($filtered)) { $db->table('dms_audit_logs')->insert($filtered); }
        } catch (\Throwable $e) { /* audit is non-critical */ }
    }

    /** @return \CodeIgniter\HTTP\ResponseInterface|mixed */
    public function signatureHealth()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.settings.view', 'signature_health');
            if ($denied !== null) {
                return $denied;
            }

            $db = $this->dmsDb();
            $this->ensureSignatureProfileSchemaDirect($db);
            $count = 0;
            try { $row = $db->query('SELECT COUNT(*) AS c FROM dms_signature_profiles')->getRowArray(); $count = (int) ($row['c'] ?? 0); } catch (\Throwable $e) { $count = -1; }
            $ctx = $this->userContext();
            $diagUserId = (int) ($ctx['factor_user_id'] ?? $ctx['user_id'] ?? $ctx['external_user_id'] ?? 0);
            $dir = '';
            $dirWritable = false;
            if ($diagUserId > 0) {
                try {
                    $dir = $this->signaturesDirDirect($diagUserId);
                    $dirWritable = is_dir($dir) && is_writable($dir);
                } catch (\Throwable $e) {
                    $dir = '';
                    $dirWritable = false;
                }
            }
            return $this->jsonSuccess(array(
                'table_exists' => $db->tableExists('dms_signature_profiles'),
                'rows' => $count,
                'signature_dir' => $dir,
                'signature_dir_writable' => $dirWritable,
                'current_user' => $ctx,
            ));
        });
    }

}
