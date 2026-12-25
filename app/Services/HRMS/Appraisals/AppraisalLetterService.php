<?php

namespace App\Services\HRMS\Appraisals;

use App\Models\HRMS\Appraisals\AppraisalResultModel;

/** Appraisal letter generation/secure streaming service. PHP 7.4 compatible. */
class AppraisalLetterService extends AppraisalResultModel
{
public function generateFinalResultLetter($brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
    {
        if (empty($meta['_appraisal_tx'])) {
            $meta['_appraisal_tx'] = 1;
            return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $payload, $viewerContext, $meta) {
                return $this->generateFinalResultLetter($brandId, $viewerUserId, $payload, $viewerContext, $meta);
            });
        }
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        if (!$this->canPublishResultsFromContext($viewerContext) && !$this->canManageResultsFromContext($viewerContext)) {
            throw new \RuntimeException('You do not have permission to generate appraisal letters.');
        }
        if (!$this->hasTable($this->tables['letters'])) {
            throw new \RuntimeException('Appraisal letter table is not installed yet. Import database/hrms_appraisal_enterprise_workflow_schema.sql.');
        }
        if (!class_exists('\\App\\Libraries\\Pdf')) {
            throw new \RuntimeException('PDF library is not available. Appraisal letters require App\\Libraries\\Pdf.');
        }

        $resultId = (int) ($payload['result_id'] ?? ($payload['id'] ?? 0));
        if ($resultId <= 0) {
            throw new \RuntimeException('Select a final result first.');
        }

        $letterType = $this->letterType((string) ($payload['letter_type'] ?? 'appraisal'));
        $detail = $this->getFinalResultDetail($brandId, $viewerUserId, $resultId, array_merge($viewerContext, array('_force_all_results' => true)));
        if (empty($detail)) {
            throw new \RuntimeException('Final result was not found.');
        }

        $status = (string) ($detail['status'] ?? '');
        if (!in_array($status, array('published', 'locked'), true)) {
            throw new \RuntimeException('Publish the final result before generating appraisal letters.');
        }

        $letterTitle = $this->letterTitleForType($letterType);
        $letterNo = $this->nextAppraisalLetterNo($brandId, $resultId, $letterType);
        $cycleId = (int) ($detail['cycle_id'] ?? 0);
        $cycleFolder = $this->letterCycleFolderSegment($detail);
        $employeeFolderId = $this->letterEmployeeFolderId($detail);
        $factorUserId = (int) ($detail['employee_factor_user_id'] ?? ($detail['employee_external_user_id'] ?? 0));

        $storage = new \App\Services\HRMS\HRMSStorageService();
        if ($factorUserId > 0) {
            $relativeDir = $storage->employeeKey(
                $factorUserId,
                \App\Services\HRMS\HRMSStorageService::CAT_APPRAISALS,
                'letters/' . $cycleFolder
            );
        } else {
            // No factor identity — keep brand-scoped private letter path under storage root.
            $relativeDir = $storage->brandKey($brandId, 'appraisals', 'letters/' . $employeeFolderId . '/' . $cycleFolder);
        }

        $versionNo = $this->nextAppraisalLetterVersion($brandId, $resultId, $letterType);
        $fileSlug = preg_replace('/[^a-z0-9\-]+/i', '-', strtolower($letterType . '-v' . $versionNo . '-' . $letterNo));
        $pdfFileName = trim($fileSlug, '-') . '.pdf';
        if ($pdfFileName === '.pdf') {
            $pdfFileName = 'appraisal-letter-v' . $versionNo . '-' . date('YmdHis') . '.pdf';
        }

        try {
            $absoluteDir = $storage->ensureDirectory($relativeDir);
        } catch (\Throwable $e) {
            throw new \RuntimeException($e->getMessage());
        }

        $renderedData = $this->buildAppraisalLetterRenderedData($detail, $letterType, $letterTitle, $letterNo);
        $html = $this->buildAppraisalLetterHtml($detail, $letterType, $letterTitle, $letterNo);
        $pdfAbsolutePath = rtrim($absoluteDir, "\\/") . DIRECTORY_SEPARATOR . $pdfFileName;
        $pdfRelativePath = $relativeDir . '/' . $pdfFileName;

        try {
            $this->writeAppraisalLetterPdf($html, $pdfAbsolutePath, $letterTitle);
        } catch (\Throwable $e) {
            if (is_file($pdfAbsolutePath)) {
                @unlink($pdfAbsolutePath);
            }
            log_message('error', 'Appraisal letter PDF failed: ' . $e->getMessage());
            throw new \RuntimeException('Unable to generate the appraisal PDF letter. Please try again or contact support.');
        }

        if (!is_file($pdfAbsolutePath) || (int) @filesize($pdfAbsolutePath) <= 0) {
            throw new \RuntimeException('Unable to generate the appraisal PDF letter. Please try again or contact support.');
        }

        $fileSize = (int) @filesize($pdfAbsolutePath);
        $fileHash = hash_file('sha256', $pdfAbsolutePath);
        $now = date('Y-m-d H:i:s');
        $templateSnapshot = array(
            'template_key' => 'hrms_appraisal_letter_' . $letterType,
            'letter_title' => $letterTitle,
            'generator' => 'HRMSAppraisalsModel::buildAppraisalLetterHtml',
            'pdf_engine' => 'App\\Libraries\\Pdf',
        );
        $metadata = array(
            'letter_type' => $letterType,
            'version_no' => $versionNo,
            'final_grade' => (string) ($detail['final_grade'] ?? ''),
            'final_score' => (float) ($detail['final_score'] ?? 0),
            'recommendation_summary' => $this->recommendationSummaryForCsv($detail['recommendation_summary'] ?? null),
            'relative_path' => $pdfRelativePath,
            'mime_type' => 'application/pdf',
            'file_size' => $fileSize,
            'file_hash' => $fileHash,
            'storage' => 'writable_hrms_appraisals',
        );

        $table = $this->tables['letters'];
        $this->supersedePreviousAppraisalLetters($brandId, $resultId, $letterType, $now);

        $row = array(
            'brand_id' => $brandId,
            'cycle_id' => $cycleId,
            'assignment_id' => (int) ($detail['assignment_id'] ?? 0),
            'final_result_id' => $resultId,
            'employee_user_id' => (int) ($detail['employee_user_id'] ?? 0),
            'letter_type' => $letterType,
            'letter_title' => $letterTitle,
            'letter_no' => $letterNo,
            'file_name' => $pdfFileName,
            'relative_path' => $pdfRelativePath,
            'storage_disk' => 'private_writable_hrms',
            'status' => 'generated',
            'generated_by_user_id' => $viewerUserId > 0 ? $viewerUserId : null,
            'generated_at' => $now,
            'metadata_json' => $this->encodeJson($metadata),
            'created_at' => $now,
            'updated_at' => $now,
        );
        if ($this->hasAppraisalColumn($table, 'pdf_relative_path')) {
            $row['pdf_relative_path'] = $pdfRelativePath;
            $row['pdf_file_name'] = $pdfFileName;
        }
        if ($this->hasAppraisalColumn($table, 'version_no')) {
            $row['version_no'] = $versionNo;
        }
        if ($this->hasAppraisalColumn($table, 'mime_type')) {
            $row['mime_type'] = 'application/pdf';
        }
        if ($this->hasAppraisalColumn($table, 'file_size')) {
            $row['file_size'] = $fileSize;
        }
        if ($this->hasAppraisalColumn($table, 'file_hash')) {
            $row['file_hash'] = $fileHash;
        }
        if ($this->hasAppraisalColumn($table, 'template_snapshot_json')) {
            $row['template_snapshot_json'] = $this->encodeJson($templateSnapshot);
        }
        if ($this->hasAppraisalColumn($table, 'rendered_data_json')) {
            $row['rendered_data_json'] = $this->encodeJson($renderedData);
        }

        $letterId = $this->dbInsertRow($table, $row);
        if ($letterId <= 0) {
            @unlink($pdfAbsolutePath);
            throw new \RuntimeException('Unable to register the appraisal letter record.');
        }

        $letter = $this->fetchFinalResultLetterById($brandId, $letterId);
        $saved = $this->getFinalResultDetail($brandId, $viewerUserId, $resultId, array_merge($viewerContext, array('_force_all_results' => true)));
        $this->writeAppraisalAudit($brandId, $viewerUserId, 'appraisal_letter.generated', array(), array(
            'letter_id' => $letterId,
            'letter_type' => $letterType,
            'version_no' => $versionNo,
            'result_id' => $resultId,
            'file_hash' => $fileHash,
        ), $meta);
        $this->notifyFinalResultEvent($brandId, $viewerUserId, $saved ?: $detail, 'letter_generated', 'Appraisal letter generated', (string) ($letterTitle . ' has been generated for your appraisal result.'));

        return array(
            'letter' => $letter,
            'selected_result' => $saved ?: array(),
        );
    }

public function streamAppraisalLetterFile($brandId, int $viewerUserId, int $letterId, array $viewerContext = [], string $disposition = 'inline', array $meta = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        $letterId = (int) $letterId;
        if ($letterId <= 0) {
            throw new \RuntimeException('Letter not found.');
        }

        $letter = $this->fetchFinalResultLetterById($brandId, $letterId);
        if (empty($letter) || (string) ($letter['status'] ?? '') === 'deleted') {
            throw new \RuntimeException('Letter not found.');
        }

        $this->assertCanAccessAppraisalLetter($brandId, $viewerUserId, $letter, $viewerContext);

        $relativePath = trim((string) ($letter['pdf_relative_path'] ?? ''));
        if ($relativePath === '') {
            $relativePath = trim((string) ($letter['relative_path'] ?? ''));
        }
        if ($relativePath === '' && is_array($letter['metadata'] ?? null) && !empty($letter['metadata']['relative_path'])) {
            $relativePath = trim((string) $letter['metadata']['relative_path']);
        }
        $absolutePath = $this->resolveAppraisalLetterAbsolutePath($relativePath);
        if ($absolutePath === '' || !is_file($absolutePath)) {
            throw new \RuntimeException('Letter file not found.');
        }

        $mime = trim((string) ($letter['mime_type'] ?? ''));
        if ($mime === '' && is_array($letter['metadata'] ?? null)) {
            $mime = trim((string) ($letter['metadata']['mime_type'] ?? ''));
        }
        if ($mime === '') {
            $mime = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION)) === 'pdf' ? 'application/pdf' : 'application/octet-stream';
        }

        $downloadName = trim((string) ($letter['file_name'] ?? ''));
        if ($downloadName === '') {
            $downloadName = basename($absolutePath);
        }

        $disposition = strtolower(trim($disposition)) === 'attachment' ? 'attachment' : 'inline';
        $this->writeAppraisalAudit($brandId, $viewerUserId, $disposition === 'attachment' ? 'appraisal_letter.downloaded' : 'appraisal_letter.previewed', array(), array(
            'letter_id' => $letterId,
            'disposition' => $disposition,
        ), $meta);

        return array(
            'letter' => $letter,
            'absolute_path' => $absolutePath,
            'mime' => $mime,
            'download_name' => $downloadName,
            'disposition' => $disposition,
        );
    }

protected function writeAppraisalLetterPdf(string $html, string $absolutePdfPath, string $title): void
    {
        if (!class_exists('\\App\\Libraries\\Pdf')) {
            throw new \RuntimeException('PDF library is not available.');
        }
        $pdf = new \App\Libraries\Pdf();
        $pdf->SetCreator('HRMS Appraisals');
        $pdf->SetAuthor('HRMS');
        $pdf->SetTitle($title);
        $pdf->SetMargins(12, 12, 12);
        $pdf->SetAutoPageBreak(true, 12);
        $pdf->AddPage();
        $clean = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html);
        $clean = preg_replace('#</?main[^>]*>#i', '', (string) $clean);
        $pdf->writeHTML((string) $clean, true, false, true, false, '');
        $pdf->Output($absolutePdfPath, 'F');
        if (!is_file($absolutePdfPath) || (int) @filesize($absolutePdfPath) <= 0) {
            throw new \RuntimeException('PDF output file was not written.');
        }
    }

protected function nextAppraisalLetterVersion($brandId, int $resultId, string $letterType): int
    {
        $table = $this->tables['letters'];
        if ($this->hasAppraisalColumn($table, 'version_no')) {
            $row = $this->fetchOne(
                "SELECT MAX(version_no) AS max_version FROM {$table} WHERE brand_id = ? AND final_result_id = ? AND letter_type = ?",
                array($brandId, $resultId, $letterType)
            );
            return max(1, ((int) ($row['max_version'] ?? 0)) + 1);
        }
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM {$table} WHERE brand_id = ? AND final_result_id = ? AND letter_type = ?",
            array($brandId, $resultId, $letterType)
        );
        return max(1, ((int) ($row['total'] ?? 0)) + 1);
    }

protected function supersedePreviousAppraisalLetters($brandId, int $resultId, string $letterType, string $now): void
    {
        $table = $this->tables['letters'];
        $rows = $this->fetchAll(
            "SELECT id FROM {$table} WHERE brand_id = ? AND final_result_id = ? AND letter_type = ? AND status IN ('generated','active','published')",
            array($brandId, $resultId, $letterType)
        );
        foreach ($rows as $row) {
            $update = array(
                'status' => 'superseded',
                'updated_at' => $now,
            );
            if ($this->hasAppraisalColumn($table, 'superseded_at')) {
                $update['superseded_at'] = $now;
            }
            $this->dbUpdateRow($table, $update, array('brand_id' => $brandId, 'id' => (int) $row['id']));
        }
    }

protected function letterCycleFolderSegment(array $detail): string
    {
        $code = preg_replace('/[^a-zA-Z0-9_\-]+/', '-', trim((string) ($detail['cycle_code'] ?? '')));
        $code = trim((string) $code, '-');
        if ($code !== '') {
            return $code;
        }
        $cycleId = (int) ($detail['cycle_id'] ?? 0);
        return $cycleId > 0 ? ('cycle-' . $cycleId) : ('cycle-' . date('Y'));
    }

protected function buildAppraisalLetterRenderedData(array $detail, string $letterType, string $letterTitle, string $letterNo): array
    {
        return array(
            'letter_type' => $letterType,
            'letter_title' => $letterTitle,
            'letter_no' => $letterNo,
            'employee_name' => (string) ($detail['employee_name'] ?? ''),
            'employee_code' => (string) ($detail['employee_code'] ?? ''),
            'department_name' => (string) ($detail['department_name'] ?? ''),
            'designation_name' => (string) ($detail['designation_name'] ?? ''),
            'cycle_name' => (string) ($detail['cycle_name'] ?? ''),
            'cycle_code' => (string) ($detail['cycle_code'] ?? ''),
            'review_period_label' => (string) ($detail['review_period_label'] ?? ''),
            'final_grade' => (string) ($detail['final_grade'] ?? ''),
            'final_rating' => (string) ($detail['final_rating'] ?? ''),
            'final_score' => isset($detail['final_score']) ? (float) $detail['final_score'] : null,
            'result_summary' => (string) ($detail['result_summary'] ?? ''),
            'recommendation_summary' => $this->recommendationSummaryForCsv($detail['recommendation_summary'] ?? null),
        );
    }

protected function assertCanAccessAppraisalLetter($brandId, int $viewerUserId, array $letter, array $viewerContext): void
    {
        if ($this->canPublishResultsFromContext($viewerContext) || $this->canManageResultsFromContext($viewerContext) || $this->canViewAllResultsFromContext($viewerContext)) {
            return;
        }

        $employeeUserId = (int) ($letter['employee_user_id'] ?? 0);
        $resultId = (int) ($letter['final_result_id'] ?? 0);

        if ($viewerUserId > 0 && $employeeUserId === $viewerUserId) {
            $detail = $this->getFinalResultDetail($brandId, $viewerUserId, $resultId, $viewerContext);
            if (!empty($detail) && in_array((string) ($detail['status'] ?? ''), array('published', 'locked'), true)) {
                return;
            }
            throw new \RuntimeException('You do not have permission to access this appraisal letter.');
        }

        if ($this->canViewTeamResultsFromContext($viewerContext) && $resultId > 0) {
            $detail = $this->getFinalResultDetail($brandId, $viewerUserId, $resultId, $viewerContext);
            if (!empty($detail) && in_array((string) ($detail['status'] ?? ''), array('published', 'locked', 'finalized'), true)) {
                return;
            }
        }

        throw new \RuntimeException('You do not have permission to access this appraisal letter.');
    }

protected function resolveAppraisalLetterAbsolutePath(string $relativePath): string
    {
        $relativePath = str_replace('\\', '/', trim($relativePath));
        $relativePath = ltrim($relativePath, '/');
        if ($relativePath === '' || strpos($relativePath, '..') !== false) {
            throw new \InvalidArgumentException('Invalid letter path.');
        }

        $allowed = (
            stripos($relativePath, 'users/') === 0
            || stripos($relativePath, 'brands/') === 0
            || stripos($relativePath, 'hrms/appraisals/') === 0
            || stripos($relativePath, 'files/users/') === 0
            || stripos($relativePath, 'private/hrms/appraisals/') === 0
        );
        if (!$allowed) {
            throw new \InvalidArgumentException('Letter path is outside the HRMS appraisal storage area.');
        }

        $storage = new \App\Services\HRMS\HRMSStorageService();
        $resolved = $storage->resolveExistingFile($relativePath);
        if ($resolved !== '' && is_file($resolved)) {
            return $resolved;
        }
        throw new \InvalidArgumentException('Letter path is outside the allowed storage area.');
    }

protected function hrmsPrivateAppraisalStorageRoot(): string
    {
        return (new \App\Services\HRMS\HRMSStorageService())->root();
    }

protected function hrmsPublicStorageRoot(): string
    {
        return dirname((new \App\Services\HRMS\HRMSStorageService())->root());
    }

protected function buildAppraisalLetterHtml(array $detail, string $letterType, string $letterTitle, string $letterNo): string
    {
        $e = function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
        $employee = (string) ($detail['employee_name'] ?? 'Employee');
        $employeeCode = (string) ($detail['employee_code'] ?? '');
        $designation = (string) ($detail['designation_name'] ?? 'Employee');
        $department = (string) ($detail['department_name'] ?? '');
        $cycle = (string) ($detail['cycle_name'] ?? 'Appraisal Cycle');
        $period = (string) ($detail['review_period_label'] ?? '');
        $grade = (string) ($detail['final_grade'] ?? '');
        $rating = (string) ($detail['final_rating'] ?? '');
        $score = isset($detail['final_score']) ? (string) $detail['final_score'] . '%' : '';
        $summary = (string) ($detail['result_summary'] ?? ($detail['hr_comments'] ?? ''));
        $recommendations = is_array($detail['recommendations'] ?? null) ? $detail['recommendations'] : array();
        $recRows = '';
        foreach ($recommendations as $rec) {
            if ((string) ($rec['recommendation_status'] ?? '') === 'rejected') { continue; }
            $recRows .= '<tr><td>' . $e($rec['recommendation_type_label'] ?? $rec['recommendation_type'] ?? '') . '</td><td>' . $e($rec['recommendation_status_label'] ?? $rec['recommendation_status'] ?? '') . '</td><td>' . $e($rec['recommendation_detail_label'] ?? '') . '</td></tr>';
        }
        if ($recRows === '') {
            $recRows = '<tr><td colspan="3">No employment action recommendation recorded.</td></tr>';
        }

        $body = $this->letterBodyForType($letterType, $employee, $grade, $rating, $score);
        $generatedAt = date('M d, Y h:i A');

        return '<!doctype html><html><head><meta charset="utf-8"><title>' . $e($letterTitle) . '</title><style>
            body{font-family:Arial,Helvetica,sans-serif;background:#f5f7fb;color:#172033;margin:0;padding:32px}.letter{max-width:860px;margin:0 auto;background:#fff;border:1px solid #d9e2ef;border-radius:10px;padding:38px;box-shadow:0 18px 50px rgba(15,23,42,.08)}
            .top{display:flex;justify-content:space-between;gap:20px;border-bottom:2px solid #e6edf6;padding-bottom:18px;margin-bottom:28px}.brand h1{margin:0;font-size:24px}.brand p,.meta p{margin:5px 0;color:#64748b;font-size:13px}.meta{text-align:right}.title{font-size:22px;margin:0 0 18px;color:#0f172a}.muted{color:#64748b}.box{border:1px solid #e2e8f0;background:#f8fafc;border-radius:8px;padding:14px;margin:16px 0}.grid{display:grid;grid-template-columns:repeat(2,1fr);gap:10px}.grid div{border-bottom:1px solid #e2e8f0;padding:8px 0}.grid span{display:block;color:#64748b;font-size:12px}.grid strong{display:block;margin-top:3px}table{width:100%;border-collapse:collapse;margin-top:12px}th,td{border:1px solid #e2e8f0;padding:9px;text-align:left;font-size:13px}th{background:#f8fafc;color:#475569}.sign{display:flex;justify-content:space-between;margin-top:44px}.sign div{width:42%;border-top:1px solid #94a3b8;padding-top:8px;color:#475569}@media print{body{background:#fff;padding:0}.letter{box-shadow:none;border:0;border-radius:0}}
            </style></head><body><main class="letter"><section class="top"><div class="brand"><h1>HRMS</h1><p>Performance Appraisal Document</p></div><div class="meta"><p><strong>Letter No:</strong> ' . $e($letterNo) . '</p><p><strong>Generated:</strong> ' . $e($generatedAt) . '</p></div></section><h2 class="title">' . $e($letterTitle) . '</h2><p>Dear <strong>' . $e($employee) . '</strong>,</p><p>' . $e($body) . '</p><section class="box"><div class="grid"><div><span>Employee Code</span><strong>' . $e($employeeCode) . '</strong></div><div><span>Designation</span><strong>' . $e($designation) . '</strong></div><div><span>Department</span><strong>' . $e($department) . '</strong></div><div><span>Cycle</span><strong>' . $e($cycle) . '</strong></div><div><span>Review Period</span><strong>' . $e($period) . '</strong></div><div><span>Final Grade</span><strong>' . $e($grade) . '</strong></div><div><span>Final Rating</span><strong>' . $e($rating) . '</strong></div><div><span>Final Score</span><strong>' . $e($score) . '</strong></div></div></section><h3>Recommendations</h3><table><thead><tr><th>Action</th><th>Status</th><th>Details</th></tr></thead><tbody>' . $recRows . '</tbody></table><h3>HR Summary</h3><p class="muted">' . nl2br($e($summary !== '' ? $summary : 'No additional HR summary recorded.')) . '</p><section class="sign"><div>HR / Authorized Signatory</div><div>Employee Acknowledgement</div></section></main><script>window.printLetter=function(){window.print();};</script></body></html>';
    }

protected function letterBodyForType(string $type, string $employee, string $grade, string $rating, string $score): string
    {
        if ($type === 'increment') {
            return 'Based on the completed appraisal cycle and management approval, your salary increment recommendation has been recorded. The effective date and payroll update will be processed separately by HR/Payroll as applicable.';
        }
        if ($type === 'promotion') {
            return 'Based on your performance review and approved recommendation, your promotion recommendation has been recorded for HR action as per company policy.';
        }
        if ($type === 'confirmation') {
            return 'Based on the completed appraisal review, your employment confirmation recommendation has been recorded for HR action as per company policy.';
        }
        if ($type === 'transfer') {
            return 'Based on the completed appraisal review, a transfer recommendation has been recorded. HR will process the transfer decision and effective date separately.';
        }
        if ($type === 'pip') {
            return 'Based on the completed appraisal review, a Performance Improvement Plan recommendation has been recorded. HR and your manager will share the improvement plan and review milestones separately.';
        }
        if ($type === 'training') {
            return 'Based on the completed appraisal review, training and development recommendations have been recorded to support your growth plan.';
        }
        return 'Your appraisal has been completed and published. Your final performance outcome has been recorded with grade ' . ($grade !== '' ? $grade : 'not specified') . ', rating ' . ($rating !== '' ? $rating : 'not specified') . ', and score ' . ($score !== '' ? $score : 'not specified') . '.';
    }

protected function nextAppraisalLetterNo($brandId, int $resultId, string $letterType): string
    {
        return 'APP-' . $brandId . '-' . $resultId . '-' . strtoupper(substr($this->letterType($letterType), 0, 3)) . '-' . date('YmdHis');
    }

protected function letterEmployeeFolderId(array $detail): string
    {
        $factorId = (int) ($detail['employee_factor_user_id'] ?? 0);
        if ($factorId > 0) { return (string) $factorId; }
        $externalId = (int) ($detail['employee_external_user_id'] ?? 0);
        if ($externalId > 0) { return (string) $externalId; }
        $employeeId = (int) ($detail['employee_user_id'] ?? 0);
        return $employeeId > 0 ? 'hrms-' . $employeeId : 'unknown';
    }

/** Generate one letter per selected result and return partial-success details. */
public function generateFinalResultLettersBulk($brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
{
    $ids = $this->normalizeLetterBulkIds($payload['result_ids'] ?? ($payload['ids'] ?? array()));
    if (empty($ids)) {
        throw new \RuntimeException('Select at least one published result for letter generation.');
    }
    if (count($ids) > 100) {
        throw new \RuntimeException('Bulk letter generation is limited to 100 results per request.');
    }
    $letterType = $this->letterType((string) ($payload['letter_type'] ?? 'appraisal'));
    $generated = array();
    $failed = array();
    foreach ($ids as $resultId) {
        try {
            $generated[] = $this->generateFinalResultLetter($brandId, $viewerUserId, array(
                'result_id' => $resultId,
                'letter_type' => $letterType,
            ), $viewerContext, $meta);
        } catch (\Throwable $e) {
            $failed[] = array('result_id' => $resultId, 'message' => $e->getMessage());
        }
    }
    return array(
        'requested_count' => count($ids),
        'generated_count' => count($generated),
        'failed_count' => count($failed),
        'generated' => $generated,
        'failed' => $failed,
        'letter_type' => $letterType,
        'partial_success' => !empty($generated) && !empty($failed),
    );
}

protected function normalizeLetterBulkIds($value): array
{
    if (is_string($value)) {
        $value = preg_split('/[\s,;]+/', $value, -1, PREG_SPLIT_NO_EMPTY);
    }
    if (!is_array($value)) { $value = array($value); }
    $ids = array();
    foreach ($value as $id) {
        $id = (int) $id;
        if ($id > 0) { $ids[$id] = $id; }
    }
    return array_values($ids);
}
}
