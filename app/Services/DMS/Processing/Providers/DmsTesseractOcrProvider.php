<?php

namespace App\Services\Dms\Processing\Providers;

use App\Services\Dms\Processing\Contracts\DmsOcrProviderInterface;
use App\Services\Dms\Processing\DmsProcessingDb;

/**
 * Tesseract-compatible OCR provider with optional PDF rasterization.
 * PHP 7.4 compatible.
 */
class DmsTesseractOcrProvider implements DmsOcrProviderInterface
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
    public function isAvailable()
    {
        $cfg = $this->dbHelper->config();
        if (empty($cfg['ocr_enabled'])) {
            return false;
        }
        $binary = (string) ($cfg['tesseract_binary'] ?? '');
        return $binary !== '' && is_file($binary);
    }

    /**
     * {@inheritdoc}
     */
    public function recognize($absolutePath, array $options = array())
    {
        $cfg = $this->dbHelper->config();
        if (empty($cfg['ocr_enabled'])) {
            return array(
                'success' => false,
                'status' => 'ocr_unavailable',
                'error_code' => 'OCR_DISABLED',
                'safe_error_message' => 'OCR is disabled.',
            );
        }
        if (!$this->isAvailable()) {
            return array(
                'success' => false,
                'status' => 'ocr_unavailable',
                'error_code' => 'TESSERACT_UNAVAILABLE',
                'safe_error_message' => 'Tesseract OCR is not installed or DMS_TESSERACT_BINARY is not set.',
                'retryable' => true,
            );
        }

        $lang = (string) ($options['language'] ?? $cfg['ocr_languages'] ?? 'eng');
        $timeout = (int) ($cfg['ocr_timeout_per_page'] ?? 60);
        $binary = (string) $cfg['tesseract_binary'];
        $inputPath = (string) $absolutePath;
        $cleanup = array();

        $ext = strtolower(pathinfo($inputPath, PATHINFO_EXTENSION));
        if ($ext === 'pdf') {
            $raster = $this->rasterizePdfFirstPage($inputPath, $cfg);
            if (empty($raster['success'])) {
                return $raster;
            }
            $inputPath = (string) $raster['image_path'];
            $cleanup[] = $inputPath;
        }

        $tmpBase = rtrim(sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR . 'dms_ocr_' . uniqid('', true);
        $outBase = $tmpBase;
        // TSV output includes word text + confidence (no separate .txt file).
        $args = array($inputPath, $outBase, '-l', $lang, '--psm', '3', 'tsv');
        $result = $this->dbHelper->runProcess($binary, $args, $timeout);
        $tsvFile = $outBase . '.tsv';
        $parsed = $this->parseTsv($tsvFile);
        $text = (string) ($parsed['text'] ?? '');
        $confidence = (float) ($parsed['confidence'] ?? 0);
        if (is_file($tsvFile)) {
            @unlink($tsvFile);
        }
        // Fallback: plain text output if TSV was empty.
        if ($text === '') {
            $txtBase = $outBase . '_txt';
            $this->dbHelper->runProcess($binary, array($inputPath, $txtBase, '-l', $lang, '--psm', '3'), $timeout);
            $txtFile = $txtBase . '.txt';
            if (is_file($txtFile)) {
                $text = trim((string) @file_get_contents($txtFile));
                @unlink($txtFile);
            }
        }
        foreach ($cleanup as $tmp) {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }

        if (empty($result['ok']) && $text === '') {
            return array(
                'success' => false,
                'status' => 'failed',
                'error_code' => 'OCR_FAILED',
                'safe_error_message' => 'OCR processing failed.',
                'retryable' => true,
            );
        }
        if ($confidence <= 0 && $text !== '') {
            $confidence = 75.0;
        }

        return array(
            'success' => true,
            'status' => 'completed',
            'provider_name' => 'tesseract',
            'language' => $lang,
            'text' => $text,
            'avg_confidence' => $confidence,
            'pages' => array(
                array(
                    'page_number' => 1,
                    'page_text' => $text,
                    'confidence' => $confidence,
                    'orientation' => null,
                    'rotation' => null,
                ),
            ),
        );
    }

    /**
     * Convert first PDF page to PNG for Tesseract when a rasterizer is available.
     *
     * @param string $pdfPath
     * @param array  $cfg
     * @return array
     */
    protected function rasterizePdfFirstPage($pdfPath, array $cfg)
    {
        $raster = (string) ($cfg['pdf_rasterizer_binary'] ?? '');
        if ($raster === '' || !is_file($raster)) {
            return array(
                'success' => false,
                'status' => 'ocr_unavailable',
                'error_code' => 'PDF_RASTERIZER_UNAVAILABLE',
                'safe_error_message' => 'PDF OCR needs pdftoppm, ImageMagick, or Ghostscript. Install one or OCR image uploads only.',
                'retryable' => true,
            );
        }

        $outBase = rtrim(sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR . 'dms_pdfocr_' . uniqid('', true);
        $baseName = strtolower(basename($raster));
        $timeout = (int) ($cfg['ocr_timeout_per_page'] ?? 60);

        if (strpos($baseName, 'pdftoppm') !== false) {
            $this->dbHelper->runProcess($raster, array('-png', '-f', '1', '-l', '1', '-singlefile', $pdfPath, $outBase), $timeout);
            $image = $outBase . '.png';
        } elseif (strpos($baseName, 'magick') !== false || $baseName === 'convert' || $baseName === 'convert.exe') {
            $image = $outBase . '.png';
            $this->dbHelper->runProcess($raster, array($pdfPath . '[0]', '-density', '200', $image), $timeout);
        } else {
            // Ghostscript
            $image = $outBase . '.png';
            $this->dbHelper->runProcess($raster, array(
                '-dSAFER', '-dBATCH', '-dNOPAUSE', '-sDEVICE=png16m', '-r200',
                '-dFirstPage=1', '-dLastPage=1',
                '-sOutputFile=' . $image,
                $pdfPath,
            ), $timeout);
        }

        if (!is_file($image)) {
            return array(
                'success' => false,
                'status' => 'failed',
                'error_code' => 'PDF_RASTERIZE_FAILED',
                'safe_error_message' => 'Unable to convert PDF page for OCR.',
                'retryable' => true,
            );
        }

        return array('success' => true, 'image_path' => $image);
    }

    /**
     * Parse Tesseract TSV into plain text + average word confidence.
     *
     * @param string $tsvFile
     * @return array{text:string,confidence:float}
     */
    protected function parseTsv($tsvFile)
    {
        if (!is_file($tsvFile)) {
            return array('text' => '', 'confidence' => 0.0);
        }
        $raw = @file_get_contents($tsvFile);
        if (!is_string($raw) || $raw === '') {
            return array('text' => '', 'confidence' => 0.0);
        }
        $lines = preg_split('/\R/', $raw);
        $sum = 0.0;
        $n = 0;
        $lineKey = null;
        $words = array();
        $outLines = array();
        foreach ($lines as $i => $line) {
            if ($i === 0 || $line === '') {
                continue;
            }
            $cols = explode("\t", $line);
            if (count($cols) < 12) {
                continue;
            }
            $level = (int) $cols[0];
            if ($level !== 5) {
                continue; // word rows only
            }
            $conf = (float) $cols[10];
            $word = trim((string) $cols[11]);
            if ($word === '' || $conf < 0) {
                continue;
            }
            $key = $cols[1] . ':' . $cols[2] . ':' . $cols[3] . ':' . $cols[4];
            if ($lineKey !== null && $key !== $lineKey) {
                if (!empty($words)) {
                    $outLines[] = implode(' ', $words);
                }
                $words = array();
            }
            $lineKey = $key;
            $words[] = $word;
            $sum += $conf;
            $n++;
        }
        if (!empty($words)) {
            $outLines[] = implode(' ', $words);
        }
        return array(
            'text' => trim(implode("\n", $outLines)),
            'confidence' => $n > 0 ? round($sum / $n, 2) : 0.0,
        );
    }

    /**
     * @param string $tsvFile
     * @return float
     */
    protected function confidenceFromTsv($tsvFile)
    {
        $parsed = $this->parseTsv($tsvFile);
        return (float) ($parsed['confidence'] ?? 0);
    }
}
