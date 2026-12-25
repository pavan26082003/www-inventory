<?php

namespace App\Models\Dms;

/**
 * Step 19 — Real PDF Generation / Export Pipeline.
 *
 * This model intentionally avoids adding more wide columns to dms_documents.
 * PDF status, output paths, hashes, and provider information live in dedicated
 * PDF pipeline tables so existing installations with a wide dms_documents table
 * remain safe.
 *
 * PHP 7.4.33 compatible. No Composer dependency is required. If Dompdf or
 * wkhtmltopdf is available later, the same pipeline can use it automatically.
 */
class DmsPdfModel extends DmsBaseModel
{
    /**
     * @return array
     */
    public function getCenterData()
    {
        return array(
            'stats' => $this->getPdfStats(),
            'profiles' => $this->getProfiles(),
            'recent_jobs' => $this->getRecentJobs(25),
            'recent_outputs' => $this->getRecentOutputs(25),
            'events' => $this->getRecentEvents(30),
            'capabilities' => $this->getCapabilities(),
        );
    }

    /**
     * @return array
     */
    public function getCapabilities()
    {
        return array(
            'dompdf_available' => class_exists('\\Dompdf\\Dompdf') ? 1 : 0,
            'shell_exec_available' => function_exists('shell_exec') && !in_array('shell_exec', array_map('trim', explode(',', (string) ini_get('disable_functions'))), true) ? 1 : 0,
            'fallback_pdf_writer' => 1,
            'fallback_note' => 'Pure-PHP fallback creates a valid text PDF when Dompdf/wkhtmltopdf is not configured.',
        );
    }

    /**
     * @return array
     */
    public function getProfiles()
    {
        if (!$this->tableExists('dms_pdf_profiles')) {
            return array($this->defaultProfile());
        }

        try {
            $rows = $this->dmsDb()->table('dms_pdf_profiles')
                ->orderBy('is_default', 'DESC')
                ->orderBy('profile_name', 'ASC')
                ->get()
                ->getResultArray();
            return !empty($rows) ? $rows : array($this->defaultProfile());
        } catch (\Throwable $e) {
            log_message('error', 'DMS PDF profiles fetch failed: ' . $e->getMessage());
            return array($this->defaultProfile());
        }
    }

    /**
     * @param string $profileKey
     * @return array
     */
    public function getProfile($profileKey = '')
    {
        $profileKey = trim((string) $profileKey);
        if (!$this->tableExists('dms_pdf_profiles')) {
            return $this->defaultProfile();
        }

        try {
            $builder = $this->dmsDb()->table('dms_pdf_profiles');
            if ($profileKey !== '') {
                $builder->where('profile_key', $profileKey);
            } else {
                $builder->where('is_default', 1);
            }
            $row = $builder->where('status', 'active')->orderBy('id', 'ASC')->get()->getRowArray();
            if (!empty($row)) {
                return $row;
            }
        } catch (\Throwable $e) {
            log_message('error', 'DMS PDF profile fetch failed: ' . $e->getMessage());
        }

        return $this->defaultProfile();
    }

    /**
     * @return array
     */
    private function defaultProfile()
    {
        return array(
            'profile_key' => 'pure_php_fallback',
            'profile_name' => 'Pure PHP Fallback PDF Writer',
            'provider_type' => 'pure_php',
            'is_default' => 1,
            'paper_size' => 'A4',
            'orientation' => 'portrait',
            'margin_top_mm' => 12,
            'margin_right_mm' => 12,
            'margin_bottom_mm' => 12,
            'margin_left_mm' => 12,
            'status' => 'active',
        );
    }

    /**
     * @param int   $documentId
     * @param array $options
     * @return array
     */
    public function generateDocumentPdf($documentId, array $options = array())
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Valid document ID is required.');
        }
        if (!$this->tableExists('dms_documents')) {
            return array('success' => false, 'message' => 'dms_documents table is missing.');
        }

        try {
            $document = $this->dmsDb()->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($document)) {
                return array('success' => false, 'message' => 'Document not found.');
            }

            $source = $this->resolveDocumentHtmlSource($document);
            $jobId = $this->createJob(array(
                'source_type' => 'document',
                'document_id' => $documentId,
                'source_record_type' => (string) ($document['related_record_type'] ?? ''),
                'source_record_id' => (string) ($document['related_record_no'] ?? $document['related_record_id'] ?? ''),
                'template_key' => (string) ($document['template_key'] ?? ''),
                'provider_key' => (string) ($options['provider_key'] ?? ''),
                'job_status' => !empty($options['queue_only']) ? 'queued' : 'processing',
                'source_html_path' => (string) ($source['source_html_path'] ?? ''),
                'source_title' => (string) ($source['title'] ?? $this->documentTitle($document)),
                'options_json' => json_encode($options),
            ));

            if ($jobId <= 0) {
                return array('success' => false, 'message' => 'Unable to create PDF job.');
            }

            if (!empty($options['queue_only'])) {
                return array('success' => true, 'queued' => true, 'job_id' => $jobId, 'message' => 'PDF job queued.');
            }

            return $this->processJob($jobId);
        } catch (\Throwable $e) {
            log_message('error', 'DMS PDF document generation failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to generate PDF: ' . $e->getMessage());
        }
    }

    /**
     * @param string $certificateNo
     * @param array  $options
     * @return array
     */
    public function generateCertificatePdf($certificateNo, array $options = array())
    {
        $certificateNo = trim((string) $certificateNo);
        if ($certificateNo === '') {
            return array('success' => false, 'message' => 'Certificate number is required.');
        }
        if (!$this->tableExists('dms_esign_certificates')) {
            return array('success' => false, 'message' => 'E-sign certificate table is missing. Import Step 16 SQL first.');
        }

        try {
            $cert = $this->dmsDb()->table('dms_esign_certificates')
                ->where('certificate_no', $certificateNo)
                ->get()
                ->getRowArray();
            if (empty($cert)) {
                return array('success' => false, 'message' => 'Certificate not found.');
            }
            $doc = array();
            if (!empty($cert['document_id']) && $this->tableExists('dms_documents')) {
                $doc = $this->dmsDb()->table('dms_documents')->where('id', (int) $cert['document_id'])->get()->getRowArray() ?: array();
            }

            $html = $this->renderCertificateHtml($cert, $doc);
            $htmlPath = $this->writePrintHtml($html, 'esign_certificate_' . $certificateNo);
            $jobId = $this->createJob(array(
                'source_type' => 'esign_certificate',
                'document_id' => (int) ($cert['document_id'] ?? 0),
                'source_record_type' => 'esign_certificate',
                'source_record_id' => $certificateNo,
                'provider_key' => (string) ($options['provider_key'] ?? ''),
                'job_status' => 'processing',
                'source_html_path' => $htmlPath,
                'source_title' => 'E-Sign Certificate ' . $certificateNo,
                'options_json' => json_encode($options),
            ));
            return $this->processJob($jobId);
        } catch (\Throwable $e) {
            log_message('error', 'DMS PDF certificate generation failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to generate certificate PDF.');
        }
    }

    /**
     * @param int   $disposalRequestId
     * @param array $options
     * @return array
     */
    public function generateDisposalCertificatePdf($disposalRequestId, array $options = array())
    {
        $disposalRequestId = (int) $disposalRequestId;
        if ($disposalRequestId <= 0) {
            return array('success' => false, 'message' => 'Valid disposal request ID is required.');
        }
        if (!$this->tableExists('dms_disposal_requests')) {
            return array('success' => false, 'message' => 'Disposal request table is missing. Import Step 7 SQL first.');
        }

        try {
            $request = $this->dmsDb()->table('dms_disposal_requests')->where('id', $disposalRequestId)->get()->getRowArray();
            if (empty($request)) {
                return array('success' => false, 'message' => 'Disposal request not found.');
            }
            $doc = array();
            if (!empty($request['document_id']) && $this->tableExists('dms_documents')) {
                $doc = $this->dmsDb()->table('dms_documents')->where('id', (int) $request['document_id'])->get()->getRowArray() ?: array();
            }
            $html = $this->renderDisposalCertificateHtml($request, $doc);
            $htmlPath = $this->writePrintHtml($html, 'disposal_certificate_' . $disposalRequestId);
            $jobId = $this->createJob(array(
                'source_type' => 'disposal_certificate',
                'document_id' => (int) ($request['document_id'] ?? 0),
                'source_record_type' => 'disposal_request',
                'source_record_id' => (string) $disposalRequestId,
                'provider_key' => (string) ($options['provider_key'] ?? ''),
                'job_status' => 'processing',
                'source_html_path' => $htmlPath,
                'source_title' => 'Disposal Certificate #' . $disposalRequestId,
                'options_json' => json_encode($options),
            ));
            return $this->processJob($jobId);
        } catch (\Throwable $e) {
            log_message('error', 'DMS PDF disposal certificate generation failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to generate disposal certificate PDF.');
        }
    }

    /**
     * @param int $limit
     * @return array
     */
    public function processPendingJobs($limit = 10)
    {
        if (!$this->tableExists('dms_pdf_jobs')) {
            return array('success' => false, 'message' => 'PDF job table is missing.');
        }
        $limit = max(1, min(50, (int) $limit));
        $processed = array();
        try {
            $jobs = $this->dmsDb()->table('dms_pdf_jobs')
                ->whereIn('job_status', array('queued', 'failed_retry'))
                ->orderBy('priority', 'DESC')
                ->orderBy('requested_at', 'ASC')
                ->limit($limit)
                ->get()
                ->getResultArray();
            foreach ($jobs as $job) {
                $processed[] = $this->processJob((int) ($job['id'] ?? 0));
            }
            return array('success' => true, 'processed_count' => count($processed), 'processed' => $processed);
        } catch (\Throwable $e) {
            log_message('error', 'DMS PDF queue processing failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to process PDF queue.');
        }
    }

    /**
     * @param int $jobId
     * @return array
     */
    public function processJob($jobId)
    {
        $jobId = (int) $jobId;
        if ($jobId <= 0 || !$this->tableExists('dms_pdf_jobs')) {
            return array('success' => false, 'message' => 'Valid PDF job ID is required.');
        }

        try {
            $job = $this->dmsDb()->table('dms_pdf_jobs')->where('id', $jobId)->get()->getRowArray();
            if (empty($job)) {
                return array('success' => false, 'message' => 'PDF job not found.');
            }

            $startedAt = $this->nowDateTime();
            $this->dmsDb()->table('dms_pdf_jobs')->where('id', $jobId)->update($this->filterExistingColumns('dms_pdf_jobs', array(
                'job_status' => 'processing',
                'started_at' => $startedAt,
                'updated_at' => $startedAt,
            )));
            $this->logPdfEvent($jobId, (int) ($job['document_id'] ?? 0), 'job_started', 'PDF generation started', 'processing');

            $profile = $this->getProfile((string) ($job['provider_key'] ?? ''));
            $html = $this->loadJobHtml($job);
            if (trim($html) === '') {
                throw new \RuntimeException('No printable HTML/content could be resolved for this PDF job.');
            }

            $jobNo = (string) ($job['job_no'] ?? ('PDF-' . $jobId));
            $printHtmlPath = $this->writePrintHtml($html, strtolower($jobNo));
            $pdfRelativePath = $this->buildPdfOutputRelativePath($job, $jobNo);
            $pdfAbsolutePath = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $pdfRelativePath);
            $this->ensureDmsStorageDirectory($pdfRelativePath);

            $providerUsed = $this->renderPdf($html, $pdfAbsolutePath, $profile, $job);
            if (!is_file($pdfAbsolutePath) || filesize($pdfAbsolutePath) <= 0) {
                throw new \RuntimeException('PDF renderer did not create an output file.');
            }

            $hash = hash_file('sha256', $pdfAbsolutePath);
            $sourceHash = hash('sha256', $html);
            $size = filesize($pdfAbsolutePath);
            $completedAt = $this->nowDateTime();
            $outputNo = 'PDF-OUT-' . date('Ymd') . '-' . strtoupper(substr(hash('sha1', $jobNo . $hash), 0, 8));

            $outputId = 0;
            if ($this->tableExists('dms_pdf_outputs')) {
                if (!empty($job['document_id'])) {
                    $this->dmsDb()->table('dms_pdf_outputs')
                        ->where('document_id', (int) $job['document_id'])
                        ->where('output_type', (string) ($job['source_type'] ?? 'document'))
                        ->update($this->filterExistingColumns('dms_pdf_outputs', array('is_current' => 0, 'updated_at' => $completedAt)));
                }
                $row = $this->filterExistingColumns('dms_pdf_outputs', array(
                    'output_no' => $outputNo,
                    'job_id' => $jobId,
                    'job_no' => $jobNo,
                    'document_id' => !empty($job['document_id']) ? (int) $job['document_id'] : null,
                    'output_type' => (string) ($job['source_type'] ?? 'document'),
                    'output_path' => $pdfRelativePath,
                    'print_html_path' => $printHtmlPath,
                    'output_mime_type' => 'application/pdf',
                    'output_size_bytes' => (int) $size,
                    'output_hash' => $hash,
                    'source_hash' => $sourceHash,
                    'provider_key' => (string) ($profile['profile_key'] ?? 'pure_php_fallback'),
                    'provider_type' => (string) $providerUsed,
                    'is_current' => 1,
                    'status' => 'ready',
                    'created_by' => $this->currentUserId(),
                    'created_by_name' => $this->currentUserName(),
                    'created_at' => $completedAt,
                    'updated_at' => $completedAt,
                ));
                $this->dmsDb()->table('dms_pdf_outputs')->insert($row);
                $outputId = (int) $this->dmsDb()->insertID();
            }

            $this->dmsDb()->table('dms_pdf_jobs')->where('id', $jobId)->update($this->filterExistingColumns('dms_pdf_jobs', array(
                'job_status' => 'completed',
                'print_html_path' => $printHtmlPath,
                'pdf_path' => $pdfRelativePath,
                'pdf_mime_type' => 'application/pdf',
                'pdf_hash' => $hash,
                'pdf_size_bytes' => (int) $size,
                'provider_used' => (string) $providerUsed,
                'completed_at' => $completedAt,
                'updated_at' => $completedAt,
            )));

            $this->updateSourceDocumentPdfPath((int) ($job['document_id'] ?? 0), $pdfRelativePath, $printHtmlPath);
            $this->logPdfEvent($jobId, (int) ($job['document_id'] ?? 0), 'job_completed', 'PDF generated successfully', 'completed', array('output_path' => $pdfRelativePath, 'hash' => $hash));
            $this->writeAuditLog(array(
                'document_id' => !empty($job['document_id']) ? (int) $job['document_id'] : null,
                'action' => 'pdf_generated',
                'description' => 'Generated PDF output ' . $outputNo,
                'module_name' => 'DMS',
                'new_value_json' => array('job_no' => $jobNo, 'output_no' => $outputNo, 'output_path' => $pdfRelativePath, 'hash' => $hash),
            ));

            return array(
                'success' => true,
                'message' => 'PDF generated successfully.',
                'job_id' => $jobId,
                'job_no' => $jobNo,
                'output_id' => $outputId,
                'output_no' => $outputNo,
                'pdf_path' => $pdfRelativePath,
                'print_html_path' => $printHtmlPath,
                'pdf_hash' => $hash,
                'provider_used' => $providerUsed,
                'download_url' => function_exists('base_url') ? base_url('dms/pdf-generation/download/' . rawurlencode($jobNo)) : '/dms/pdf-generation/download/' . rawurlencode($jobNo),
                'print_url' => function_exists('base_url') ? base_url('dms/pdf-generation/print/' . rawurlencode($jobNo)) : '/dms/pdf-generation/print/' . rawurlencode($jobNo),
            );
        } catch (\Throwable $e) {
            $failedAt = $this->nowDateTime();
            try {
                $this->dmsDb()->table('dms_pdf_jobs')->where('id', $jobId)->update($this->filterExistingColumns('dms_pdf_jobs', array(
                    'job_status' => 'failed',
                    'error_message' => $e->getMessage(),
                    'completed_at' => $failedAt,
                    'updated_at' => $failedAt,
                )));
                $this->logPdfEvent($jobId, 0, 'job_failed', $e->getMessage(), 'failed');
            } catch (\Throwable $ignore) {
                /* ignore */
            }
            log_message('error', 'DMS PDF job failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'PDF generation failed: ' . $e->getMessage(), 'job_id' => $jobId);
        }
    }

    /**
     * @param string|int $identifier
     * @return array
     */
    public function getOutputByIdentifier($identifier)
    {
        if (!$this->tableExists('dms_pdf_jobs')) {
            return array();
        }
        $identifier = trim((string) $identifier);
        if ($identifier === '') {
            return array();
        }
        try {
            $builder = $this->dmsDb()->table('dms_pdf_jobs j')
                ->select('j.*, o.output_no, o.output_path, o.print_html_path AS output_print_html_path, o.output_hash, o.output_size_bytes, o.output_mime_type, o.status AS output_status')
                ->join('dms_pdf_outputs o', 'o.job_id = j.id AND o.is_current = 1', 'left')
                ->groupStart()
                    ->where('j.job_no', $identifier)
                    ->orWhere('j.id', ctype_digit($identifier) ? (int) $identifier : 0)
                ->groupEnd()
                ->orderBy('j.id', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();
            return !empty($builder) ? $builder : array();
        } catch (\Throwable $e) {
            log_message('error', 'DMS PDF output lookup failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @param array $output
     * @return string
     */
    public function absoluteOutputPath(array $output)
    {
        $path = (string) ($output['output_path'] ?? $output['pdf_path'] ?? '');
        return $this->resolveDmsAbsolutePath($path);
    }

    /**
     * @param array $output
     * @return string
     */
    public function printableHtml(array $output)
    {
        $path = (string) ($output['output_print_html_path'] ?? $output['print_html_path'] ?? $output['source_html_path'] ?? '');
        $abs = $this->resolveDmsAbsolutePath($path);
        if ($abs !== '' && is_file($abs)) {
            return (string) file_get_contents($abs);
        }
        return '<h1>PDF Print Preview</h1><p>Printable HTML is not available for this job.</p>';
    }

    /**
     * @param array $data
     * @return int
     */
    private function createJob(array $data)
    {
        if (!$this->tableExists('dms_pdf_jobs')) {
            return 0;
        }
        $now = $this->nowDateTime();
        $jobNo = 'PDF-' . date('Ymd') . '-' . strtoupper(substr(hash('sha1', microtime(true) . json_encode($data) . random_int(1000, 9999)), 0, 8));
        $row = $this->filterExistingColumns('dms_pdf_jobs', array(
            'job_no' => $jobNo,
            'source_type' => (string) ($data['source_type'] ?? 'document'),
            'document_id' => !empty($data['document_id']) ? (int) $data['document_id'] : null,
            'source_record_type' => (string) ($data['source_record_type'] ?? ''),
            'source_record_id' => (string) ($data['source_record_id'] ?? ''),
            'template_key' => (string) ($data['template_key'] ?? ''),
            'source_title' => (string) ($data['source_title'] ?? 'DMS Document'),
            'requested_format' => 'pdf',
            'provider_key' => (string) ($data['provider_key'] ?? ''),
            'job_status' => (string) ($data['job_status'] ?? 'queued'),
            'priority' => (int) ($data['priority'] ?? 5),
            'source_html_path' => (string) ($data['source_html_path'] ?? ''),
            'options_json' => (string) ($data['options_json'] ?? '{}'),
            'requested_by' => $this->currentUserId(),
            'requested_by_name' => $this->currentUserName(),
            'requested_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $this->dmsDb()->table('dms_pdf_jobs')->insert($row);
        return (int) $this->dmsDb()->insertID();
    }

    /**
     * @param array $document
     * @return array
     */
    private function resolveDocumentHtmlSource(array $document)
    {
        $paths = array(
            (string) ($document['generated_html_path'] ?? ''),
            (string) ($document['preview_path'] ?? ''),
            (string) ($document['file_path'] ?? ''),
        );

        if ($this->tableExists('dms_generated_document_previews')) {
            try {
                $preview = $this->dmsDb()->table('dms_generated_document_previews')
                    ->where('document_id', (int) ($document['id'] ?? 0))
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getRowArray();
                if (!empty($preview['html_path'])) {
                    array_unshift($paths, (string) $preview['html_path']);
                }
            } catch (\Throwable $e) {
                /* ignore */
            }
        }

        foreach ($paths as $path) {
            $absolute = $this->resolveDmsAbsolutePath($path);
            if ($absolute !== '' && is_file($absolute)) {
                $ext = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));
                if (in_array($ext, array('html', 'htm', 'txt'), true)) {
                    return array(
                        'title' => $this->documentTitle($document),
                        'source_html_path' => $path,
                        'html' => (string) file_get_contents($absolute),
                    );
                }
                if ($ext === 'pdf') {
                    return array(
                        'title' => $this->documentTitle($document),
                        'source_html_path' => '',
                        'html' => $this->wrapExistingPdfNotice($document, $path),
                    );
                }
            }
        }

        return array(
            'title' => $this->documentTitle($document),
            'source_html_path' => '',
            'html' => $this->renderDocumentSummaryHtml($document),
        );
    }

    /**
     * @param array $job
     * @return string
     */
    private function loadJobHtml(array $job)
    {
        $path = (string) ($job['source_html_path'] ?? '');
        $absolute = $this->resolveDmsAbsolutePath($path);
        if ($absolute !== '' && is_file($absolute)) {
            return (string) file_get_contents($absolute);
        }
        $documentId = (int) ($job['document_id'] ?? 0);
        if ($documentId > 0 && $this->tableExists('dms_documents')) {
            $doc = $this->dmsDb()->table('dms_documents')->where('id', $documentId)->get()->getRowArray() ?: array();
            $source = $this->resolveDocumentHtmlSource($doc);
            return (string) ($source['html'] ?? '');
        }
        return '<h1>' . htmlspecialchars((string) ($job['source_title'] ?? 'DMS PDF'), ENT_QUOTES, 'UTF-8') . '</h1><p>No source document content was available.</p>';
    }

    /**
     * @param string $html
     * @param string $absolutePdfPath
     * @param array  $profile
     * @param array  $job
     * @return string
     */
    private function renderPdf($html, $absolutePdfPath, array $profile, array $job)
    {
        $provider = strtolower(trim((string) ($profile['provider_type'] ?? 'pure_php')));

        if (($provider === 'dompdf' || $provider === 'auto') && class_exists('\\Dompdf\\Dompdf')) {
            $dompdf = new \Dompdf\Dompdf();
            $dompdf->loadHtml($html);
            $dompdf->setPaper((string) ($profile['paper_size'] ?? 'A4'), (string) ($profile['orientation'] ?? 'portrait'));
            $dompdf->render();
            file_put_contents($absolutePdfPath, $dompdf->output());
            return 'dompdf';
        }

        $wkhtml = trim((string) ($profile['wkhtmltopdf_path'] ?? ''));
        if (($provider === 'wkhtmltopdf' || ($provider === 'auto' && $wkhtml !== '')) && $wkhtml !== '' && function_exists('shell_exec')) {
            $htmlPath = $this->writePrintHtml($html, 'wkhtml_source_' . (string) ($job['job_no'] ?? time()));
            $htmlAbs = $this->resolveDmsAbsolutePath($htmlPath);
            if ($htmlAbs !== '') {
                $cmd = escapeshellarg($wkhtml) . ' ' . escapeshellarg($htmlAbs) . ' ' . escapeshellarg($absolutePdfPath) . ' 2>&1';
                shell_exec($cmd);
                if (is_file($absolutePdfPath) && filesize($absolutePdfPath) > 0) {
                    return 'wkhtmltopdf';
                }
            }
        }

        $title = (string) ($job['source_title'] ?? 'DMS Document');
        $this->writeSimplePdf($absolutePdfPath, $title, $html);
        return 'pure_php_fallback';
    }

    /**
     * @param string $html
     * @param string $safeKey
     * @return string
     */
    private function writePrintHtml($html, $safeKey)
    {
        $safeKey = preg_replace('/[^a-zA-Z0-9._-]+/', '_', strtolower((string) $safeKey));
        $safeKey = trim($safeKey, '._-');
        if ($safeKey === '') { $safeKey = 'dms_pdf_print'; }
        $stored = $safeKey . '_' . date('His') . '.html';
        $relative = 'file/dms/pdf/print/' . date('Ym') . '/' . $stored;
        $dir = $this->ensureDmsStorageDirectory($relative);
        $absolute = $dir . DIRECTORY_SEPARATOR . $stored;
        file_put_contents($absolute, $this->normalizePrintableHtml($html));
        return $relative;
    }

    /**
     * @param array  $job
     * @param string $jobNo
     * @return string
     */
    private function buildPdfOutputRelativePath(array $job, $jobNo)
    {
        $safe = preg_replace('/[^a-zA-Z0-9._-]+/', '_', strtolower((string) $jobNo));
        return 'file/dms/pdf/output/' . date('Ym') . '/' . $safe . '.pdf';
    }

    /**
     * @param int    $documentId
     * @param string $pdfPath
     * @param string $printHtmlPath
     * @return void
     */
    private function updateSourceDocumentPdfPath($documentId, $pdfPath, $printHtmlPath)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) { return; }
        $now = $this->nowDateTime();
        if ($this->tableExists('dms_documents')) {
            try {
                $update = $this->filterExistingColumns('dms_documents', array(
                    'generated_pdf_path' => (string) $pdfPath,
                    'preview_path' => (string) $printHtmlPath,
                    'updated_at' => $now,
                ));
                if (!empty($update)) {
                    $this->dmsDb()->table('dms_documents')->where('id', $documentId)->update($update);
                }
            } catch (\Throwable $e) { /* ignore */ }
        }
        if ($this->tableExists('dms_generated_document_previews')) {
            try {
                $this->dmsDb()->table('dms_generated_document_previews')
                    ->where('document_id', $documentId)
                    ->update($this->filterExistingColumns('dms_generated_document_previews', array(
                        'pdf_path' => (string) $pdfPath,
                        'updated_at' => $now,
                    )));
            } catch (\Throwable $e) { /* ignore */ }
        }
    }

    /**
     * @return array
     */
    private function getPdfStats()
    {
        $stats = array('queued' => 0, 'completed_today' => 0, 'failed' => 0, 'outputs' => 0);
        try {
            if ($this->tableExists('dms_pdf_jobs')) {
                $stats['queued'] = (int) ($this->dmsDb()->table('dms_pdf_jobs')->where('job_status', 'queued')->countAllResults() ?: 0);
                $stats['failed'] = (int) ($this->dmsDb()->table('dms_pdf_jobs')->where('job_status', 'failed')->countAllResults() ?: 0);
                $stats['completed_today'] = (int) ($this->dmsDb()->table('dms_pdf_jobs')->where('job_status', 'completed')->where('completed_at >=', date('Y-m-d') . ' 00:00:00')->countAllResults() ?: 0);
            }
            if ($this->tableExists('dms_pdf_outputs')) {
                $stats['outputs'] = (int) ($this->dmsDb()->table('dms_pdf_outputs')->where('status', 'ready')->countAllResults() ?: 0);
            }
        } catch (\Throwable $e) {
            log_message('error', 'DMS PDF stats failed: ' . $e->getMessage());
        }
        return $stats;
    }

    /**
     * @param int $limit
     * @return array
     */
    private function getRecentJobs($limit)
    {
        if (!$this->tableExists('dms_pdf_jobs')) { return array(); }
        try {
            return $this->dmsDb()->table('dms_pdf_jobs')->orderBy('id', 'DESC')->limit((int) $limit)->get()->getResultArray();
        } catch (\Throwable $e) { return array(); }
    }

    /**
     * @param int $limit
     * @return array
     */
    private function getRecentOutputs($limit)
    {
        if (!$this->tableExists('dms_pdf_outputs')) { return array(); }
        try {
            return $this->dmsDb()->table('dms_pdf_outputs o')
                ->select('o.*, d.document_title, d.title, d.file_name')
                ->join('dms_documents d', 'd.id = o.document_id', 'left')
                ->orderBy('o.id', 'DESC')
                ->limit((int) $limit)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) { return array(); }
    }

    /**
     * @param int $limit
     * @return array
     */
    private function getRecentEvents($limit)
    {
        if (!$this->tableExists('dms_pdf_events')) { return array(); }
        try {
            return $this->dmsDb()->table('dms_pdf_events')->orderBy('id', 'DESC')->limit((int) $limit)->get()->getResultArray();
        } catch (\Throwable $e) { return array(); }
    }

    /**
     * @param int    $jobId
     * @param int    $documentId
     * @param string $eventType
     * @param string $title
     * @param string $status
     * @param array  $context
     * @return void
     */
    private function logPdfEvent($jobId, $documentId, $eventType, $title, $status = 'logged', array $context = array())
    {
        if (!$this->tableExists('dms_pdf_events')) { return; }
        try {
            $payload = array(
                'job_id' => (int) $jobId ?: null,
                'document_id' => (int) $documentId ?: null,
                'event_type' => (string) $eventType,
                'event_title' => (string) $title,
                'event_payload_json' => json_encode($context),
                'event_hash' => hash('sha256', (string) $jobId . (string) $eventType . json_encode($context) . microtime(true)),
                'user_id' => $this->currentUserId(),
                'user_name' => $this->currentUserName(),
                'status' => (string) $status,
                'created_at' => $this->nowDateTime(),
            );
            $this->dmsDb()->table('dms_pdf_events')->insert($this->filterExistingColumns('dms_pdf_events', $payload));
        } catch (\Throwable $e) {
            log_message('warning', 'DMS PDF event log failed: ' . $e->getMessage());
        }
    }

    /**
     * @param string $html
     * @return string
     */
    private function normalizePrintableHtml($html)
    {
        $html = trim((string) $html);
        if ($html === '') {
            $html = '<p>No document content available.</p>';
        }
        if (stripos($html, '<html') !== false) {
            return $html;
        }
        return '<!doctype html><html><head><meta charset="utf-8"><title>DMS PDF Print</title>'
            . '<style>body{font-family:Arial,sans-serif;color:#111827;margin:32px;line-height:1.55}.dms-pdf-watermark{position:fixed;right:20px;top:10px;color:#9ca3af;font-size:11px}table{border-collapse:collapse;width:100%}td,th{border:1px solid #e5e7eb;padding:6px}h1,h2,h3{color:#111827}</style>'
            . '</head><body><div class="dms-pdf-watermark">Generated by DMS</div>' . $html . '</body></html>';
    }

    /**
     * @param array $document
     * @return string
     */
    private function renderDocumentSummaryHtml(array $document)
    {
        $rows = array(
            'Document No' => (string) ($document['document_no'] ?? $document['document_code'] ?? $document['id'] ?? ''),
            'Title' => $this->documentTitle($document),
            'Type' => (string) ($document['document_type'] ?? ''),
            'Module' => (string) ($document['module_name'] ?? ''),
            'Record' => (string) ($document['related_record_no'] ?? $document['related_record_id'] ?? ''),
            'Owner' => (string) ($document['owner_name'] ?? ''),
            'Status' => (string) ($document['status'] ?? $document['lifecycle_status'] ?? ''),
        );
        $html = '<h1>' . htmlspecialchars($this->documentTitle($document), ENT_QUOTES, 'UTF-8') . '</h1><table>';
        foreach ($rows as $label => $value) {
            $html .= '<tr><th style="text-align:left;width:180px;">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</th><td>' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '</td></tr>';
        }
        $html .= '</table><p>This PDF was generated from the DMS document record because rich source content was not available.</p>';
        return $html;
    }

    /**
     * @param array  $document
     * @param string $path
     * @return string
     */
    private function wrapExistingPdfNotice(array $document, $path)
    {
        return '<h1>' . htmlspecialchars($this->documentTitle($document), ENT_QUOTES, 'UTF-8') . '</h1>'
            . '<p>The source document is already a PDF. DMS registered this PDF generation event and preserved the original file path.</p>'
            . '<p><strong>Source:</strong> ' . htmlspecialchars((string) $path, ENT_QUOTES, 'UTF-8') . '</p>';
    }

    /**
     * @param array $cert
     * @param array $doc
     * @return string
     */
    private function renderCertificateHtml(array $cert, array $doc)
    {
        return '<h1>E-Sign Certificate</h1>'
            . '<table>'
            . '<tr><th>Certificate No</th><td>' . htmlspecialchars((string) ($cert['certificate_no'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><th>Document</th><td>' . htmlspecialchars($this->documentTitle($doc), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><th>Signer</th><td>' . htmlspecialchars((string) ($cert['signer_name'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><th>Signer Email</th><td>' . htmlspecialchars((string) ($cert['signer_email'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><th>Issued At</th><td>' . htmlspecialchars((string) ($cert['issued_at'] ?? $cert['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><th>Certificate Hash</th><td><code>' . htmlspecialchars((string) ($cert['certificate_hash'] ?? ''), ENT_QUOTES, 'UTF-8') . '</code></td></tr>'
            . '<tr><th>Status</th><td>' . htmlspecialchars((string) ($cert['certificate_status'] ?? 'valid'), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '</table><p>This certificate PDF is generated from DMS e-sign evidence records.</p>';
    }

    /**
     * @param array $request
     * @param array $doc
     * @return string
     */
    private function renderDisposalCertificateHtml(array $request, array $doc)
    {
        return '<h1>Document Disposal Certificate</h1>'
            . '<table>'
            . '<tr><th>Disposal Request ID</th><td>' . htmlspecialchars((string) ($request['id'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><th>Document</th><td>' . htmlspecialchars($this->documentTitle($doc), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><th>Disposal Method</th><td>' . htmlspecialchars((string) ($request['disposal_method'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><th>Status</th><td>' . htmlspecialchars((string) ($request['status'] ?? $request['approval_status'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><th>Requested At</th><td>' . htmlspecialchars((string) ($request['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><th>Reason</th><td>' . htmlspecialchars((string) ($request['reason'] ?? $request['disposal_reason'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '</table><p>This certificate records the final DMS disposal evidence trail.</p>';
    }

    /**
     * @param string $absolutePath
     * @param string $title
     * @param string $html
     * @return void
     */
    private function writeSimplePdf($absolutePath, $title, $html)
    {
        $text = html_entity_decode(strip_tags(str_replace(array('<br>', '<br/>', '<br />', '</p>', '</tr>'), "\n", (string) $html)), ENT_QUOTES, 'UTF-8');
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string) $text);
        $text = preg_replace('/\R{3,}/u', "\n\n", (string) $text);
        $lines = array();
        foreach (explode("\n", $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                $lines[] = '';
                continue;
            }
            $wrapped = wordwrap($line, 92, "\n", true);
            foreach (explode("\n", $wrapped) as $wrappedLine) {
                $lines[] = $wrappedLine;
            }
        }
        if (empty($lines)) {
            $lines = array((string) $title, 'No document content available.');
        }
        array_unshift($lines, (string) $title, 'Generated: ' . date('d-m-Y H:i:s'), '');
        $pages = array_chunk($lines, 48);
        $this->writePdfObjects($absolutePath, $pages);
    }

    /**
     * @param string $absolutePath
     * @param array  $pages
     * @return void
     */
    private function writePdfObjects($absolutePath, array $pages)
    {
        $objects = array();
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $nextId = 4;
        $pageIds = array();
        foreach ($pages as $pageLines) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $pageIds[] = $pageId;
            $stream = $this->pdfPageStream($pageLines);
            $objects[$contentId] = '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents ' . $contentId . ' 0 R >>';
        }
        $kids = array();
        foreach ($pageIds as $id) { $kids[] = $id . ' 0 R'; }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($pageIds) . ' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = array(0 => 0);
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $max = max(array_keys($objects));
        $pdf .= "xref\n0 " . ($max + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $off = isset($offsets[$i]) ? $offsets[$i] : 0;
            $pdf .= sprintf('%010d 00000 n ', $off) . "\n";
        }
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF";
        file_put_contents($absolutePath, $pdf);
    }

    /**
     * @param array $lines
     * @return string
     */
    private function pdfPageStream(array $lines)
    {
        $stream = "BT\n/F1 10 Tf\n50 790 Td\n14 TL\n";
        foreach ($lines as $line) {
            $stream .= '(' . $this->pdfEscape((string) $line) . ") Tj\nT*\n";
        }
        $stream .= "ET";
        return $stream;
    }

    /**
     * @param string $text
     * @return string
     */
    private function pdfEscape($text)
    {
        $text = iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', (string) $text);
        if ($text === false) { $text = ''; }
        return str_replace(array('\\', '(', ')'), array('\\\\', '\\(', '\\)'), $text);
    }
}
