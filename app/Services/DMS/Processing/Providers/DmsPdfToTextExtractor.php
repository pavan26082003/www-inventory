<?php

namespace App\Services\Dms\Processing\Providers;

use App\Services\Dms\Processing\Contracts\DmsTextExtractorInterface;
use App\Services\Dms\Processing\DmsProcessingDb;

/**
 * Text extraction: plain text, CSV, DOCX/XLSX/PPTX basics, PDF via pdftotext.
 * PHP 7.4.33 compatible.
 */
class DmsPdfToTextExtractor implements DmsTextExtractorInterface
{
    /** @var DmsProcessingDb */
    protected $dbHelper;

    public function __construct(DmsProcessingDb $dbHelper = null)
    {
        $this->dbHelper = $dbHelper ? $dbHelper : new DmsProcessingDb();
    }

    /**
     * {@inheritdoc}
     */
    public function extract($absolutePath, $mimeType, $extension, array $options = array())
    {
        $cfg = $this->dbHelper->config();
        $maxChars = (int) ($cfg['text_extraction_max_characters'] ?? 2000000);
        $extension = strtolower((string) $extension);
        $mimeType = strtolower((string) $mimeType);

        if (!is_file($absolutePath)) {
            return array(
                'success' => false,
                'status' => 'failed',
                'error_code' => 'FILE_MISSING',
                'safe_error_message' => 'File unavailable for text extraction.',
            );
        }

        if (in_array($extension, array('txt', 'csv', 'log'), true) || strpos($mimeType, 'text/') === 0) {
            $text = @file_get_contents($absolutePath);
            $text = is_string($text) ? $text : '';
            return $this->ok($text, 'builtin_text', '1.0', $maxChars);
        }

        if (in_array($extension, array('docx', 'xlsx', 'pptx'), true)) {
            $text = $this->extractFromOfficeZip($absolutePath, $extension, $maxChars);
            if ($text === null) {
                return array(
                    'success' => false,
                    'status' => 'failed',
                    'error_code' => 'OFFICE_EXTRACT_FAILED',
                    'safe_error_message' => 'Could not extract text from office document.',
                );
            }
            return $this->ok($text, 'builtin_office_zip', '1.0', $maxChars);
        }

        if ($extension === 'pdf' || $mimeType === 'application/pdf') {
            $binary = (string) ($cfg['pdftotext_binary'] ?? '');
            if ($binary === '') {
                // Lightweight probe: attempt to read raw PDF strings (not OCR).
                $probe = $this->probePdfText($absolutePath, $maxChars);
                if ($probe['has_text']) {
                    return $this->ok($probe['text'], 'builtin_pdf_probe', '1.0', $maxChars, $probe['page_count']);
                }
                return array(
                    'success' => true,
                    'status' => 'completed',
                    'extractor_name' => 'builtin_pdf_probe',
                    'extractor_version' => '1.0',
                    'text' => '',
                    'character_count' => 0,
                    'page_count' => $probe['page_count'],
                    'has_meaningful_text' => false,
                    'needs_ocr' => true,
                );
            }
            $result = $this->dbHelper->runProcess($binary, array('-layout', '-enc', 'UTF-8', $absolutePath, '-'), (int) ($cfg['text_extraction_timeout'] ?? 120));
            if (!empty($result['disabled'])) {
                return array(
                    'success' => false,
                    'status' => 'scanner_unavailable',
                    'error_code' => 'PDFTOTEXT_UNAVAILABLE',
                    'safe_error_message' => 'PDF text extraction tool is not available.',
                    'needs_ocr' => true,
                );
            }
            if (empty($result['ok'])) {
                return array(
                    'success' => false,
                    'status' => 'failed',
                    'error_code' => 'PDFTOTEXT_FAILED',
                    'safe_error_message' => 'PDF text extraction failed.',
                    'needs_ocr' => true,
                );
            }
            $text = (string) ($result['stdout'] ?? '');
            $has = $this->hasMeaningfulText($text);
            return array_merge($this->ok($text, 'pdftotext', '1.0', $maxChars), array(
                'has_meaningful_text' => $has,
                'needs_ocr' => !$has,
            ));
        }

        return array(
            'success' => false,
            'status' => 'unsupported',
            'error_code' => 'UNSUPPORTED_FORMAT',
            'safe_error_message' => 'Text extraction is not supported for this file type.',
        );
    }

    /**
     * @param string $text
     * @param string $name
     * @param string $version
     * @param int    $maxChars
     * @param int    $pageCount
     * @return array
     */
    protected function ok($text, $name, $version, $maxChars, $pageCount = null)
    {
        $text = (string) $text;
        if (strlen($text) > $maxChars) {
            $text = substr($text, 0, $maxChars);
        }
        return array(
            'success' => true,
            'status' => 'completed',
            'extractor_name' => $name,
            'extractor_version' => $version,
            'text' => $text,
            'character_count' => strlen($text),
            'page_count' => $pageCount,
            'has_meaningful_text' => $this->hasMeaningfulText($text),
            'needs_ocr' => !$this->hasMeaningfulText($text),
        );
    }

    /**
     * @param string $text
     * @return bool
     */
    public function hasMeaningfulText($text)
    {
        $compact = preg_replace('/\s+/', '', (string) $text);
        return is_string($compact) && strlen($compact) >= 40;
    }

    /**
     * @param string $absolutePath
     * @param int    $maxChars
     * @return array
     */
    protected function probePdfText($absolutePath, $maxChars)
    {
        $raw = @file_get_contents($absolutePath, false, null, 0, min(4000000, filesize($absolutePath) ?: 0));
        $raw = is_string($raw) ? $raw : '';
        $pageCount = substr_count($raw, '/Type /Page');
        if ($pageCount <= 0) {
            $pageCount = max(1, substr_count($raw, '/Page'));
        }
        $text = '';
        if (preg_match_all('/\\((\\\\.|[^\\\\)]){3,}\\)/s', $raw, $m)) {
            foreach ($m[0] as $chunk) {
                $piece = trim($chunk, '()');
                $piece = str_replace(array('\\n', '\\r', '\\t'), array("\n", "\r", "\t"), $piece);
                $piece = preg_replace('/\\\\(.)/', '$1', $piece);
                if (preg_match('/[A-Za-z0-9]{3,}/', (string) $piece)) {
                    $text .= $piece . "\n";
                }
                if (strlen($text) > $maxChars) {
                    break;
                }
            }
        }
        return array(
            'text' => $text,
            'page_count' => $pageCount,
            'has_text' => $this->hasMeaningfulText($text),
        );
    }

    /**
     * @param string $absolutePath
     * @param string $extension
     * @param int    $maxChars
     * @return string|null
     */
    protected function extractFromOfficeZip($absolutePath, $extension, $maxChars)
    {
        if (!class_exists('ZipArchive')) {
            return null;
        }
        $zip = new \ZipArchive();
        if ($zip->open($absolutePath) !== true) {
            return null;
        }
        $targets = array();
        if ($extension === 'docx') {
            $targets[] = 'word/document.xml';
        } elseif ($extension === 'xlsx') {
            for ($i = 1; $i <= 20; $i++) {
                $targets[] = 'xl/sharedStrings.xml';
                $targets[] = 'xl/worksheets/sheet' . $i . '.xml';
            }
        } else {
            for ($i = 1; $i <= 50; $i++) {
                $targets[] = 'ppt/slides/slide' . $i . '.xml';
            }
        }
        $text = '';
        $seen = array();
        foreach ($targets as $name) {
            if (isset($seen[$name])) {
                continue;
            }
            $seen[$name] = true;
            $xml = $zip->getFromName($name);
            if ($xml === false) {
                continue;
            }
            $plain = trim(html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8'));
            if ($plain !== '') {
                $text .= $plain . "\n";
            }
            if (strlen($text) > $maxChars) {
                break;
            }
        }
        $zip->close();
        return $text;
    }
}
