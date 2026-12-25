<?php

namespace App\Models\HRMS;

use Config\ERP_Database;

/**
 * HRMSOnboardingDocumentsModel — onboarding document requirements and checklist (hrms_db).
 *
 * Document vault (DMS) is optional at boot: Recruitment onboarding can load without
 * DocumentVaultService / dms_* tables installed. Vault is only required for
 * upload/attach/sync operations.
 */
class HRMSOnboardingDocumentsModel extends HRMSBaseModel
{
    /** @var object|null */
    protected $vault = null;

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Lazy DocumentVaultService. Throws when vault PHP is not deployed.
     *
     * @return object
     */
    protected function vault()
    {
        if ($this->vault !== null) {
            return $this->vault;
        }

        $class = 'App\\Services\\DMS\\DocumentVaultService';
        if (!class_exists($class)) {
            throw new \InvalidArgumentException(
                'Document vault is not installed on this server. Deploy DocumentVaultService and run universal_document_vault.sql, or use eFactor personal documents.'
            );
        }

        $this->vault = new $class();
        return $this->vault;
    }

    public function isVaultAvailable(): bool
    {
        if (!class_exists('App\\Services\\DMS\\DocumentVaultService')) {
            return false;
        }
        $row = $this->dmsFetchOne(
            "SELECT COUNT(*) total FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('dms_documents','dms_document_versions','dms_document_types')"
        );
        return (int) ($row['total'] ?? 0) === 3;
    }

    public function isSecureLocalAvailable(): bool
    {
        return $this->tableExists('hrms_onboarding_document_versions')
            && $this->columnExists('hrms_onboarding_document_checklist', 'local_current_version_id');
    }

    protected function dmsFetchAll(string $sql, array $params = array()): array
    {
        try {
            $db = ERP_Database::connect();
        } catch (\Throwable $e) {
            log_message('error', 'HRMS onboarding DMS fetch connect failed: ' . $e->getMessage());
            return array();
        }

        try {
            $stmt = $db->prepare($sql);
            if (!$stmt) {
                return array();
            }

            if (!empty($params)) {
                $types = str_repeat('s', count($params));
                $refs = array();
                foreach ($params as $k => $v) {
                    $refs[$k] = $v;
                }
                $bind = array_merge(array($types), $refs);
                $tmp = array();
                foreach ($bind as $key => $value) {
                    $tmp[$key] = &$bind[$key];
                }
                call_user_func_array(array($stmt, 'bind_param'), $tmp);
            }

            if (!$stmt->execute()) {
                $stmt->close();
                return array();
            }

            $result = $stmt->get_result();
            $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : array();
            $stmt->close();
            return $rows;
        } catch (\Throwable $e) {
            log_message('error', 'HRMS onboarding optional DMS query failed: ' . $e->getMessage());
            return array();
        }
    }

    protected function dmsFetchOne(string $sql, array $params = array()): array
    {
        $rows = $this->dmsFetchAll($sql, $params);
        return $rows[0] ?? array();
    }

    public function listRequirements($brandId, array $filters = array()): array
    {
        if (!$this->tableExists('hrms_onboarding_document_requirements')) {
            return array();
        }

        $sql = 'SELECT * FROM hrms_onboarding_document_requirements WHERE brand_id = ?';
        $params = array($brandId);

        if (isset($filters['is_active'])) {
            $sql .= ' AND is_active = ?';
            $params[] = (int) !empty($filters['is_active']);
        }

        $sql .= ' ORDER BY sort_order ASC, id ASC';
        $rows = $this->fetchAll($sql, $params);

        foreach ($rows as &$row) {
            $type = $this->dmsFetchOne(
                'SELECT * FROM dms_document_types WHERE id = ? LIMIT 1',
                array((int) ($row['document_type_id'] ?? 0))
            );
            $row['document_type'] = $type;
            $row['document_name'] = $type['document_name'] ?? ('Type #' . ($row['document_type_id'] ?? ''));
        }
        unset($row);

        return $rows;
    }

    public function saveRequirement($brandId, array $data): int
    {
        if (!$this->tableExists('hrms_onboarding_document_requirements')) {
            throw new \RuntimeException('Onboarding document requirements table is missing. Run universal_document_vault.sql on hrms_db.');
        }

        $now = date('Y-m-d H:i:s');
        $payload = array(
            'brand_id' => $brandId,
            'branch_id' => !empty($data['branch_id']) ? \App\Services\HRMS\Authorization\FactorBranchId::normalize($data['branch_id'] ?? '') : null,
            'department_id' => !empty($data['department_id']) ? (int) $data['department_id'] : null,
            'designation_id' => !empty($data['designation_id']) ? (int) $data['designation_id'] : null,
            'employment_type' => trim((string) ($data['employment_type'] ?? '')) ?: null,
            'document_type_id' => (int) ($data['document_type_id'] ?? 0),
            'is_required' => !isset($data['is_required']) || !empty($data['is_required']) ? 1 : 0,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => !isset($data['is_active']) || !empty($data['is_active']) ? 1 : 0,
            'updated_at' => $now,
        );

        if ($payload['document_type_id'] <= 0) {
            throw new \InvalidArgumentException('Document type is required.');
        }

        $id = (int) ($data['id'] ?? 0);
        if ($id > 0) {
            $this->updateRows('hrms_onboarding_document_requirements', $payload, array('id' => $id, 'brand_id' => $brandId));
            return $id;
        }

        $payload['created_at'] = $now;
        return $this->insertRow('hrms_onboarding_document_requirements', $payload);
    }

    public function resolveRequirementsForOnboarding(array $record): array
    {
        if (!$this->tableExists('hrms_onboarding_document_requirements')) {
            return array();
        }

        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($record['brand_id'] ?? '');
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($record['offered_branch_id'] ?? ($record['job_branch_id'] ?? ''));
        $departmentId = (int) ($record['offered_department_id'] ?? ($record['job_department_id'] ?? 0));
        $designationId = (int) ($record['offered_designation_id'] ?? ($record['job_designation_id'] ?? 0));
        $employmentType = trim((string) ($record['offer_employment_type'] ?? ''));

        $sql = 'SELECT * FROM hrms_onboarding_document_requirements
                WHERE brand_id = ? AND is_active = 1
                AND (branch_id IS NULL OR branch_id = 0 OR branch_id = ?)
                AND (department_id IS NULL OR department_id = 0 OR department_id = ?)
                AND (designation_id IS NULL OR designation_id = 0 OR designation_id = ?)
                AND (employment_type IS NULL OR employment_type = \'\' OR employment_type = ?)
                ORDER BY sort_order ASC, id ASC';

        $rows = $this->fetchAll($sql, array($brandId, $branchId, $departmentId, $designationId, $employmentType));

        return $rows;
    }

    public function deleteRequirement($brandId, int $id): bool
    {
        if ($id <= 0 || !$this->tableExists('hrms_onboarding_document_requirements')) {
            return false;
        }

        $row = $this->fetchOne(
            'SELECT id FROM hrms_onboarding_document_requirements WHERE id = ? AND brand_id = ? LIMIT 1',
            array($id, $brandId)
        );
        if (empty($row)) {
            throw new \InvalidArgumentException('Document requirement was not found.');
        }

        return $this->executeStatement(
            'DELETE FROM hrms_onboarding_document_requirements WHERE id = ? AND brand_id = ?',
            array($id, $brandId)
        );
    }

    protected function defaultOnboardingRequirements($brandId): array
    {
        return array();
    }

    public function ensureChecklistRows($brandId, int $onboardingId, int $candidateId, array $record): void
    {
        if (!$this->tableExists('hrms_onboarding_document_checklist')) {
            return;
        }
        if (empty($this->fetchOne(
            'SELECT id FROM hrms_onboarding_records WHERE id = ? AND brand_id = ? LIMIT 1',
            array($onboardingId, $brandId)
        ))) {
            return;
        }

        $requirements = $this->resolveRequirementsForOnboarding($record);
        $now = date('Y-m-d H:i:s');

        foreach ($requirements as $req) {
            $typeId = (int) ($req['document_type_id'] ?? 0);
            if ($typeId <= 0) {
                continue;
            }

            $existing = $this->fetchOne(
                'SELECT id FROM hrms_onboarding_document_checklist WHERE onboarding_id = ? AND document_type_id = ? LIMIT 1',
                array($onboardingId, $typeId)
            );

            if (!empty($existing)) {
                continue;
            }

            $insert = array(
                'onboarding_id' => $onboardingId,
                'candidate_id' => $candidateId > 0 ? $candidateId : null,
                'subject_user_id' => !empty($record['main_user_id']) ? (int) $record['main_user_id'] : null,
                'document_type_id' => $typeId,
                'dms_document_id' => null,
                'requirement_status' => 'missing',
                'verification_status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            );
            if ($this->columnExists('hrms_onboarding_document_checklist', 'brand_id')) {
                $insert['brand_id'] = $brandId;
            }
            if ($this->columnExists('hrms_onboarding_document_checklist', 'requirement_id')) {
                $insert['requirement_id'] = (int) ($req['id'] ?? 0) ?: null;
                $insert['is_required'] = !empty($req['is_required']) ? 1 : 0;
                $insert['blocks_conversion'] = !empty($req['is_required']) ? 1 : 0;
            }
            $this->insertRow('hrms_onboarding_document_checklist', $insert);
        }
    }

    public function getChecklistWithDocuments($brandId, int $onboardingId): array
    {
        if (!$this->tableExists('hrms_onboarding_document_checklist')) {
            return array();
        }

        $rows = $this->fetchAll(
            'SELECT c.* FROM hrms_onboarding_document_checklist c
             INNER JOIN hrms_onboarding_records n ON n.id = c.onboarding_id
             WHERE n.brand_id = ? AND c.onboarding_id = ? ORDER BY c.id ASC',
            array($brandId, $onboardingId)
        );

        $requirements = $this->listRequirements($brandId, array('is_active' => true));
        $reqMap = array();
        foreach ($requirements as $req) {
            $reqMap[(int) ($req['document_type_id'] ?? 0)] = $req;
        }

        foreach ($rows as &$row) {
            $typeId = (int) ($row['document_type_id'] ?? 0);
            $type = $this->dmsFetchOne('SELECT * FROM dms_document_types WHERE id = ? LIMIT 1', array($typeId));
            $row['document_type'] = $type;
            $row['document_name'] = $type['document_name'] ?? ('Type #' . $typeId);
            $storedClassification = array_key_exists('is_required', $row) && $row['is_required'] !== null;
            $configuredClassification = isset($reqMap[$typeId]);
            $row['classification_resolved'] = $storedClassification || $configuredClassification;
            $row['is_required'] = $storedClassification
                ? (!empty($row['is_required']) ? 1 : 0)
                : (!empty($reqMap[$typeId]['is_required']) ? 1 : 0);
            $row['blocks_conversion'] = array_key_exists('blocks_conversion', $row) && $row['blocks_conversion'] !== null
                ? (!empty($row['blocks_conversion']) ? 1 : 0)
                : $row['is_required'];

            $docId = (int) ($row['dms_document_id'] ?? 0);
            $localVersionId = (int) ($row['local_current_version_id'] ?? 0);
            if ($docId > 0) {
                $doc = $this->dmsFetchOne('SELECT * FROM dms_documents WHERE id = ? AND brand_id = ? LIMIT 1', array($docId, $brandId));
                $row['document'] = $doc;
                if (!empty($doc['current_version_id'])) {
                    $row['version'] = $this->dmsFetchOne('SELECT * FROM dms_document_versions WHERE id = ? LIMIT 1', array((int) $doc['current_version_id']));
                }
                $row['storage_driver'] = 'dms';
            } elseif ($localVersionId > 0 && $this->tableExists('hrms_onboarding_document_versions')) {
                $version = $this->fetchOne(
                    'SELECT * FROM hrms_onboarding_document_versions
                     WHERE id = ? AND brand_id = ? AND onboarding_id = ? AND checklist_id = ? LIMIT 1',
                    array($localVersionId, $brandId, $onboardingId, (int) $row['id'])
                );
                $row['document'] = array();
                $row['version'] = array(
                    'id' => (int) ($version['id'] ?? 0),
                    'file_original_name' => (string) ($version['original_name'] ?? ''),
                    'mime_type' => (string) ($version['mime_type'] ?? ''),
                    'size_bytes' => (int) ($version['size_bytes'] ?? 0),
                    'sha256_hash' => (string) ($version['sha256_hash'] ?? ''),
                    'version_no' => (int) ($version['version_no'] ?? 0),
                );
                $row['local_version_id'] = (int) ($version['id'] ?? 0);
                $row['storage_driver'] = 'secure_local';
            } else {
                $row['document'] = array();
                $row['version'] = array();
                $row['storage_driver'] = '';
            }
        }
        unset($row);

        return $rows;
    }

    public function attachUploadedDocument($brandId, int $checklistId, int $documentId, int $onboardingId = 0): void
    {
        if ($checklistId <= 0 || $documentId <= 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $owned = $this->fetchOne(
            'SELECT c.id FROM hrms_onboarding_document_checklist c
             INNER JOIN hrms_onboarding_records n ON n.id = c.onboarding_id
             WHERE n.brand_id = ? AND c.id = ?' . ($onboardingId > 0 ? ' AND c.onboarding_id = ?' : '') . ' LIMIT 1',
            $onboardingId > 0 ? array($brandId, $checklistId, $onboardingId) : array($brandId, $checklistId)
        );
        if (empty($owned)) {
            return;
        }
        $where = array('id' => $checklistId);
        if ($onboardingId > 0) {
            $where['onboarding_id'] = $onboardingId;
        }

        $this->updateRows('hrms_onboarding_document_checklist', array(
            'dms_document_id' => $documentId,
            'requirement_status' => 'submitted',
            'verification_status' => 'pending',
            'updated_at' => $now,
        ), $where);
    }

    public function markChecklistSubmitted(int $checklistId, int $documentId): void
    {
        $this->updateRows('hrms_onboarding_document_checklist', array(
            'dms_document_id' => $documentId,
            'requirement_status' => 'submitted',
            'verification_status' => 'pending',
            'updated_at' => date('Y-m-d H:i:s'),
        ), array('id' => $checklistId));
    }

    public function markChecklistVerified(int $checklistId): void
    {
        $this->updateRows('hrms_onboarding_document_checklist', array(
            'verification_status' => 'verified',
            'requirement_status' => 'submitted',
            'updated_at' => date('Y-m-d H:i:s'),
        ), array('id' => $checklistId));
    }

    public function markChecklistRejected(int $checklistId): void
    {
        $this->updateRows('hrms_onboarding_document_checklist', array(
            'verification_status' => 'rejected',
            'requirement_status' => 'resubmission_required',
            'updated_at' => date('Y-m-d H:i:s'),
        ), array('id' => $checklistId));
    }

    public function attachLocalDocument($brandId, int $onboardingId, int $checklistId, int $actorUserId, array $file): array
    {
        if (!$this->isSecureLocalAvailable()) {
            throw new \RuntimeException('The reviewed onboarding document fallback migration is not installed.');
        }
        $owned = $this->fetchOne(
            'SELECT c.id FROM hrms_onboarding_document_checklist c
             INNER JOIN hrms_onboarding_records n ON n.id = c.onboarding_id
             WHERE c.id = ? AND c.onboarding_id = ? AND n.brand_id = ? LIMIT 1',
            array($checklistId, $onboardingId, $brandId)
        );
        if (empty($owned)) {
            throw new \InvalidArgumentException('Onboarding document checklist item was not found.');
        }
        foreach (array('storage_path','original_name','mime_type','sha256') as $required) {
            if (trim((string) ($file[$required] ?? '')) === '') {
                throw new \InvalidArgumentException('Stored onboarding document metadata is incomplete.');
            }
        }
        $this->beginTransaction();
        try {
            $next = $this->fetchOne(
                'SELECT COALESCE(MAX(version_no),0) + 1 next_version
                 FROM hrms_onboarding_document_versions
                 WHERE brand_id = ? AND onboarding_id = ? AND checklist_id = ? FOR UPDATE',
                array($brandId, $onboardingId, $checklistId)
            );
            $versionId = $this->insertRow('hrms_onboarding_document_versions', array(
                'brand_id' => $brandId,
                'onboarding_id' => $onboardingId,
                'checklist_id' => $checklistId,
                'version_no' => max(1, (int) ($next['next_version'] ?? 1)),
                'storage_path' => (string) $file['storage_path'],
                'original_name' => substr(basename(str_replace('\\', '/', (string) $file['original_name'])), 0, 255),
                'mime_type' => substr((string) $file['mime_type'], 0, 150),
                'size_bytes' => max(0, (int) ($file['size_bytes'] ?? 0)),
                'sha256_hash' => (string) $file['sha256'],
                'uploaded_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'created_at' => date('Y-m-d H:i:s'),
            ));
            if ($versionId <= 0) {
                throw new \RuntimeException('Unable to preserve the onboarding document version.');
            }
            $updated = $this->updateRows('hrms_onboarding_document_checklist', array(
                'storage_driver' => 'secure_local',
                'local_current_version_id' => $versionId,
                'requirement_status' => 'submitted',
                'verification_status' => 'pending',
                'submitted_at' => date('Y-m-d H:i:s'),
                'reviewed_by_user_id' => null,
                'reviewed_at' => null,
                'review_note' => null,
                'updated_at' => date('Y-m-d H:i:s'),
            ), array('id' => $checklistId, 'onboarding_id' => $onboardingId, 'brand_id' => $brandId));
            if (!$updated) {
                throw new \RuntimeException('Unable to attach the onboarding document version.');
            }
            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }
        return $this->localDocument($brandId, $onboardingId, $checklistId);
    }

    public function localDocument($brandId, int $onboardingId, int $checklistId): array
    {
        if (!$this->isSecureLocalAvailable()) {
            return array();
        }
        return $this->fetchOne(
            'SELECT v.*,c.verification_status,c.requirement_status
             FROM hrms_onboarding_document_checklist c
             INNER JOIN hrms_onboarding_records n ON n.id = c.onboarding_id AND n.brand_id = ?
             INNER JOIN hrms_onboarding_document_versions v
               ON v.id = c.local_current_version_id AND v.brand_id = n.brand_id
              AND v.onboarding_id = c.onboarding_id AND v.checklist_id = c.id
             WHERE c.brand_id = ? AND c.onboarding_id = ? AND c.id = ? LIMIT 1',
            array($brandId, $brandId, $onboardingId, $checklistId)
        );
    }

    public function reviewLocalDocument($brandId, int $onboardingId, int $checklistId, int $actorUserId, string $status, string $note = ''): array
    {
        if (!in_array($status, array('verified','rejected'), true)) {
            throw new \InvalidArgumentException('Choose verified or rejected.');
        }
        $row = $this->localDocument($brandId, $onboardingId, $checklistId);
        if (empty($row)) {
            throw new \InvalidArgumentException('Secure onboarding document was not found.');
        }
        $note = trim($note);
        if ($status === 'rejected' && $note === '') {
            throw new \InvalidArgumentException('Document rejection reason is required.');
        }
        $this->updateRows('hrms_onboarding_document_checklist', array(
            'verification_status' => $status,
            'requirement_status' => $status === 'verified' ? 'submitted' : 'resubmission_required',
            'reviewed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'reviewed_at' => date('Y-m-d H:i:s'),
            'review_note' => $note !== '' ? $note : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ), array('brand_id' => $brandId, 'onboarding_id' => $onboardingId, 'id' => $checklistId));
        return $this->localDocument($brandId, $onboardingId, $checklistId);
    }

    public function assertRequiredDocumentsReady($brandId, int $onboardingId): array
    {
        $checklist = $this->getChecklistWithDocuments($brandId, $onboardingId);
        $blocking = array();

        foreach ($checklist as $row) {
            if (empty($row['classification_resolved'])) {
                $blocking[] = array(
                    'document_name' => (string) ($row['document_name'] ?? 'Document'),
                    'reason' => 'classification_unresolved',
                    'checklist_id' => (int) $row['id'],
                );
                continue;
            }
            if (empty($row['is_required'])) {
                continue;
            }

            $type = $row['document_type'] ?? array();
            // Every required onboarding document must receive an explicit HR
            // verification. A missing DMS type lookup must never turn upload
            // alone into a readiness pass for the secure-local fallback.
            $needsVerification = !empty($type['needs_verification']) || !empty($row['is_required']);
            $status = (string) ($row['requirement_status'] ?? 'missing');
            $verification = (string) ($row['verification_status'] ?? 'pending');
            $name = (string) ($row['document_name'] ?? 'Document');

            if ($status === 'missing' || (empty($row['dms_document_id']) && empty($row['local_version_id']))) {
                $blocking[] = array('document_name' => $name, 'reason' => 'missing', 'checklist_id' => (int) $row['id']);
                continue;
            }

            if ($status === 'resubmission_required' || $verification === 'rejected') {
                $blocking[] = array('document_name' => $name, 'reason' => 'rejected', 'checklist_id' => (int) $row['id']);
                continue;
            }

            if ($needsVerification && $verification !== 'verified') {
                $blocking[] = array('document_name' => $name, 'reason' => 'not_verified', 'checklist_id' => (int) $row['id']);
            }
        }

        return $blocking;
    }

    public function syncSubjectUserId($brandId, int $onboardingId, int $erpUserId): void
    {
        if ($erpUserId <= 0 || !$this->tableExists('hrms_onboarding_document_checklist')) {
            return;
        }
        if (empty($this->fetchOne(
            'SELECT id FROM hrms_onboarding_records WHERE id = ? AND brand_id = ? LIMIT 1',
            array($onboardingId, $brandId)
        ))) {
            return;
        }

        $rows = $this->fetchAll(
            'SELECT c.id, c.dms_document_id FROM hrms_onboarding_document_checklist c
             INNER JOIN hrms_onboarding_records n ON n.id = c.onboarding_id
             WHERE n.brand_id = ? AND c.onboarding_id = ?',
            array($brandId, $onboardingId)
        );

        $docIds = array();
        foreach ($rows as $row) {
            $docId = (int) ($row['dms_document_id'] ?? 0);
            if ($docId > 0) {
                $docIds[] = $docId;
            }
        }

        $this->updateRows('hrms_onboarding_document_checklist', array(
            'subject_user_id' => $erpUserId,
            'updated_at' => date('Y-m-d H:i:s'),
        ), array('onboarding_id' => $onboardingId));

        if (!empty($docIds)) {
            try {
                $this->vault()->syncSubjectUserIdForDocuments($docIds, $erpUserId);
            } catch (\Throwable $e) {
                log_message('error', 'HRMS onboarding vault sync skipped: ' . $e->getMessage());
            }
        }
    }

    private function tableExists(string $table): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?",
            array($table)
        );

        return (int) ($row['total'] ?? 0) > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            array($table, $column)
        );
        return (int) ($row['total'] ?? 0) > 0;
    }
}
