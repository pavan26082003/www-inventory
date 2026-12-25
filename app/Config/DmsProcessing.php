<?php

namespace Config;

/**
 * DMS shared processing foundation settings (env-driven).
 * PHP 7.4.33 compatible — no hardcoded executable paths or tenant IDs.
 */
class DmsProcessing
{
    /**
     * @return array
     */
    public static function all()
    {
        return array(
            'ocr_enabled' => self::boolEnv('DMS_OCR_ENABLED', true),
            'tesseract_binary' => self::resolveBinary(
                self::strEnv('DMS_TESSERACT_BINARY', ''),
                array(
                    'C:\\Program Files\\Tesseract-OCR\\tesseract.exe',
                    'C:\\Program Files (x86)\\Tesseract-OCR\\tesseract.exe',
                    'tesseract',
                    'tesseract.exe',
                    'C:\\Ampps\\bin\\tesseract.exe',
                    'C:\\Program Files\\Ampps\\bin\\tesseract.exe',
                    '/usr/bin/tesseract',
                    '/usr/local/bin/tesseract',
                )
            ),
            'pdftotext_binary' => self::resolveBinary(
                self::strEnv('DMS_PDFTOTEXT_BINARY', ''),
                array_merge(
                    self::wingetPopplerBins('pdftotext.exe'),
                    array(
                        'pdftotext',
                        'pdftotext.exe',
                        'C:\\Program Files\\poppler\\Library\\bin\\pdftotext.exe',
                        'C:\\Ampps\\bin\\pdftotext.exe',
                        'C:\\Program Files\\Ampps\\bin\\pdftotext.exe',
                        '/usr/bin/pdftotext',
                        '/usr/local/bin/pdftotext',
                    )
                )
            ),
            'pdf_rasterizer_binary' => self::resolveBinary(
                self::strEnv('DMS_PDF_RASTERIZER_BINARY', ''),
                array_merge(
                    self::wingetPopplerBins('pdftoppm.exe'),
                    array(
                        'pdftoppm',
                        'pdftoppm.exe',
                        'magick',
                        'magick.exe',
                        'gswin64c.exe',
                        'gswin32c.exe',
                        'gs',
                        'C:\\Program Files\\gs\\gs10.00.0\\bin\\gswin64c.exe',
                        '/usr/bin/pdftoppm',
                        '/usr/bin/gs',
                    )
                )
            ),
            'ocr_languages' => self::strEnv('DMS_OCR_LANGUAGES', 'eng'),
            'ocr_timeout_per_page' => self::intEnv('DMS_OCR_TIMEOUT_PER_PAGE', 60),
            'ocr_review_confidence' => self::floatEnv('DMS_OCR_REVIEW_CONFIDENCE', 70.0),
            'ocr_auto_accept_confidence' => self::floatEnv('DMS_OCR_AUTO_ACCEPT_CONFIDENCE', 92.0),
            'malware_scan_enabled' => self::boolEnv('DMS_MALWARE_SCAN_ENABLED', false),
            'malware_scan_required' => self::boolEnv('DMS_MALWARE_SCAN_REQUIRED', false),
            'clamav_binary' => self::strEnv('DMS_CLAMAV_BINARY', ''),
            'clamav_host' => self::strEnv('DMS_CLAMAV_HOST', ''),
            'clamav_port' => self::intEnv('DMS_CLAMAV_PORT', 3310),
            'malware_scan_timeout' => self::intEnv('DMS_MALWARE_SCAN_TIMEOUT', 60),

            'text_extraction_timeout' => self::intEnv('DMS_TEXT_EXTRACTION_TIMEOUT', 120),
            'text_extraction_max_pages' => self::intEnv('DMS_TEXT_EXTRACTION_MAX_PAGES', 200),
            'text_extraction_max_characters' => self::intEnv('DMS_TEXT_EXTRACTION_MAX_CHARACTERS', 2000000),

            'queue_lock_minutes' => self::intEnv('DMS_QUEUE_LOCK_MINUTES', 20),
            'queue_max_attempts' => self::intEnv('DMS_QUEUE_MAX_ATTEMPTS', 5),
            'queue_batch_size' => self::intEnv('DMS_QUEUE_BATCH_SIZE', 1),

            'zip_max_entries' => self::intEnv('DMS_ZIP_MAX_ENTRIES', 200),
            'zip_max_uncompressed_bytes' => self::intEnv('DMS_ZIP_MAX_UNCOMPRESSED_BYTES', 104857600),

            'feature_classification' => self::boolEnv('DMS_CLASSIFICATION_ENABLED', false),
            'feature_advanced_metadata' => self::boolEnv('DMS_ADVANCED_METADATA_EXTRACTION_ENABLED', false),
            'feature_email_ingestion' => self::boolEnv('DMS_EMAIL_INGESTION_ENABLED', false),
            'feature_watched_folder' => self::boolEnv('DMS_WATCHED_FOLDER_ENABLED', false),
            'feature_barcode' => self::boolEnv('DMS_BARCODE_ENABLED', false),
            'feature_version_comparison' => self::boolEnv('DMS_VERSION_COMPARISON_ENABLED', false),
            'feature_redaction' => self::boolEnv('DMS_REDACTION_ENABLED', false),
            'feature_ai' => self::boolEnv('DMS_AI_ENABLED', false),
            'feature_semantic_search' => self::boolEnv('DMS_SEMANTIC_SEARCH_ENABLED', false),
            'feature_scanner_ingestion' => self::boolEnv('DMS_SCANNER_INGESTION_ENABLED', false),
            'feature_bulk_migration' => self::boolEnv('DMS_BULK_MIGRATION_ENABLED', false),
        );
    }

    /**
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    public static function get($key, $default = null)
    {
        $all = self::all();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    /**
     * Locate Poppler binaries installed via WinGet (path varies by machine).
     *
     * @param string $exeName
     * @return array
     */
    protected static function wingetPopplerBins($exeName)
    {
        $exeName = (string) $exeName;
        $out = array();
        $roots = array();
        $local = getenv('LOCALAPPDATA');
        if (is_string($local) && $local !== '') {
            $roots[] = rtrim($local, '\\/') . '\\Microsoft\\WinGet\\Packages';
        }
        $roots[] = 'C:\\Users\\DELL\\AppData\\Local\\Microsoft\\WinGet\\Packages';
        foreach ($roots as $root) {
            if (!is_dir($root)) {
                continue;
            }
            $matches = glob($root . '\\oschwartz10612.Poppler*\\poppler-*\\Library\\bin\\' . $exeName);
            if (is_array($matches)) {
                foreach ($matches as $m) {
                    if (is_file($m)) {
                        $out[] = $m;
                    }
                }
            }
        }
        return $out;
    }

    /**
     * @param string $name
     * @param bool   $default
     * @return bool
     */
    protected static function boolEnv($name, $default)
    {
        $raw = self::rawEnv($name);
        if ($raw === null || $raw === '') {
            return (bool) $default;
        }
        $v = strtolower(trim((string) $raw));
        if (in_array($v, array('1', 'true', 'yes', 'on'), true)) {
            return true;
        }
        if (in_array($v, array('0', 'false', 'no', 'off'), true)) {
            return false;
        }
        return (bool) $default;
    }

    /**
     * @param string $name
     * @param string $default
     * @return string
     */
    protected static function strEnv($name, $default)
    {
        $raw = self::rawEnv($name);
        if ($raw === null || $raw === '') {
            return (string) $default;
        }
        return trim((string) $raw);
    }

    /**
     * @param string $name
     * @param int    $default
     * @return int
     */
    protected static function intEnv($name, $default)
    {
        $raw = self::rawEnv($name);
        if ($raw === null || $raw === '') {
            return (int) $default;
        }
        return (int) $raw;
    }

    /**
     * @param string $name
     * @param float  $default
     * @return float
     */
    protected static function floatEnv($name, $default)
    {
        $raw = self::rawEnv($name);
        if ($raw === null || $raw === '') {
            return (float) $default;
        }
        return (float) $raw;
    }

    /**
     * @param string $name
     * @return string|null
     */
    protected static function rawEnv($name)
    {
        self::loadLocalEnvFile();
        if (function_exists('env')) {
            $v = env($name);
            if ($v !== null && $v !== false) {
                return (string) $v;
            }
        }
        $g = getenv($name);
        if ($g === false) {
            return null;
        }
        return (string) $g;
    }

    /**
     * Optional local overrides for AMPPS (writable/dms-processing.local.env).
     *
     * @return void
     */
    protected static function loadLocalEnvFile()
    {
        static $loaded = false;
        if ($loaded) {
            return;
        }
        $loaded = true;
        $path = '';
        if (defined('WRITEPATH')) {
            $path = rtrim(WRITEPATH, '\\/') . DIRECTORY_SEPARATOR . 'dms-processing.local.env';
        }
        if ($path === '' || !is_file($path)) {
            $fallback = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'dms-processing.local.env';
            if (is_file($fallback)) {
                $path = $fallback;
            }
        }
        if ($path === '' || !is_file($path)) {
            return;
        }
        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return;
        }
        foreach ($lines as $line) {
            $line = trim((string) $line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                continue;
            }
            list($key, $val) = explode('=', $line, 2);
            $key = trim($key);
            $val = trim($val);
            if ($key === '') {
                continue;
            }
            if (getenv($key) === false || getenv($key) === '') {
                putenv($key . '=' . $val);
                $_ENV[$key] = $val;
                $_SERVER[$key] = $val;
            }
        }
    }

    /**
     * Resolve an executable from explicit config or candidate list / PATH.
     *
     * @param string $configured
     * @param array  $candidates
     * @return string
     */
    protected static function resolveBinary($configured, array $candidates)
    {
        $configured = trim((string) $configured);
        if ($configured !== '') {
            if (is_file($configured) && !self::isWindowsFakeConvert($configured)) {
                return $configured;
            }
            $which = self::whichBinary($configured);
            if ($which !== '') {
                return $which;
            }
        }
        foreach ($candidates as $candidate) {
            $candidate = trim((string) $candidate);
            if ($candidate === '') {
                continue;
            }
            if ((strpos($candidate, '/') !== false || strpos($candidate, '\\') !== false) && is_file($candidate) && !self::isWindowsFakeConvert($candidate)) {
                return $candidate;
            }
            $which = self::whichBinary($candidate);
            if ($which !== '') {
                return $which;
            }
        }
        return '';
    }

    /**
     * @param string $name
     * @return string
     */
    protected static function whichBinary($name)
    {
        $name = trim((string) $name);
        if ($name === '') {
            return '';
        }
        if (is_file($name)) {
            return $name;
        }
        $paths = explode(PATH_SEPARATOR, (string) getenv('PATH'));
        foreach ($paths as $path) {
            $full = rtrim($path, '\\/') . DIRECTORY_SEPARATOR . $name;
            if (is_file($full) && !self::isWindowsFakeConvert($full)) {
                return $full;
            }
            if (strtolower(substr($name, -4)) !== '.exe') {
                $fullExe = $full . '.exe';
                if (is_file($fullExe) && !self::isWindowsFakeConvert($fullExe)) {
                    return $fullExe;
                }
            }
        }
        return '';
    }

    /**
     * Windows ships system32\convert.exe — not ImageMagick.
     *
     * @param string $path
     * @return bool
     */
    protected static function isWindowsFakeConvert($path)
    {
        $norm = strtolower(str_replace('\\', '/', (string) $path));
        return (bool) preg_match('#/(?:windows/)?system32/convert\\.exe$#', $norm);
    }

    /**
     * Runtime status for Settings / Processing Monitor.
     *
     * @return array
     */
    public static function runtimeStatus()
    {
        $all = self::all();
        $tess = (string) ($all['tesseract_binary'] ?? '');
        $pdf = (string) ($all['pdftotext_binary'] ?? '');
        $raster = (string) ($all['pdf_rasterizer_binary'] ?? '');
        if ($raster !== '' && self::isWindowsFakeConvert($raster)) {
            $raster = '';
        }
        return array(
            'ocr_enabled' => !empty($all['ocr_enabled']),
            'tesseract_configured' => $tess !== '',
            'tesseract_available' => $tess !== '' && is_file($tess),
            'tesseract_binary' => $tess,
            'pdftotext_configured' => $pdf !== '',
            'pdftotext_available' => $pdf !== '' && is_file($pdf),
            'pdftotext_binary' => $pdf,
            'pdf_rasterizer_configured' => $raster !== '',
            'pdf_rasterizer_available' => $raster !== '' && is_file($raster),
            'pdf_rasterizer_binary' => $raster,
            'malware_scan_enabled' => !empty($all['malware_scan_enabled']),
            'ocr_ready' => !empty($all['ocr_enabled']) && $tess !== '' && is_file($tess),
            'text_extract_ready' => true,
            'languages' => (string) ($all['ocr_languages'] ?? 'eng'),
            'install_hint' => !empty($all['ocr_enabled']) && $tess !== '' && is_file($tess)
                ? 'OCR engine detected. Upload an image/scanned PDF with Auto-OCR enabled, then run: php writable/dms_queue_work_once.php'
                : 'Install Tesseract OCR and optionally Poppler (pdftotext/pdftoppm). Set DMS_TESSERACT_BINARY / DMS_PDFTOTEXT_BINARY if not auto-detected.',
        );
    }
}
