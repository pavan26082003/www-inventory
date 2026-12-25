<?php

namespace App\Services\Dms\Processing\Providers;

use App\Services\Dms\Processing\Contracts\DmsMalwareScannerInterface;
use App\Services\Dms\Processing\DmsProcessingDb;

/**
 * ClamAV-compatible malware scanner adapter.
 * PHP 7.4.33 compatible.
 */
class DmsClamAvScanner implements DmsMalwareScannerInterface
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
    public function scan($absolutePath)
    {
        $cfg = $this->dbHelper->config();
        if (empty($cfg['malware_scan_enabled'])) {
            return array(
                'status' => 'disabled',
                'provider' => 'clamav',
                'safe_message' => 'Malware scanning is disabled.',
                'retryable' => false,
            );
        }

        $absolutePath = (string) $absolutePath;
        if ($absolutePath === '' || !is_file($absolutePath)) {
            return array(
                'status' => 'failed',
                'provider' => 'clamav',
                'safe_message' => 'File could not be scanned.',
                'retryable' => true,
            );
        }

        $binary = (string) ($cfg['clamav_binary'] ?? '');
        $host = (string) ($cfg['clamav_host'] ?? '');
        $timeout = (int) ($cfg['malware_scan_timeout'] ?? 60);

        if ($binary !== '') {
            $result = $this->dbHelper->runProcess($binary, array('--no-summary', $absolutePath), $timeout);
            if (!empty($result['disabled'])) {
                return $this->unavailable('Scanner binary is not available.');
            }
            $combined = strtolower((string) ($result['stdout'] ?? '') . ' ' . (string) ($result['stderr'] ?? ''));
            if ((int) ($result['exit_code'] ?? -1) === 1 || strpos($combined, 'found') !== false) {
                return array(
                    'status' => 'infected',
                    'provider' => 'clamav',
                    'threat_name' => 'detected_threat',
                    'safe_message' => 'Malware signature detected. File quarantined.',
                    'retryable' => false,
                );
            }
            if (!empty($result['ok'])) {
                return array(
                    'status' => 'clean',
                    'provider' => 'clamav',
                    'safe_message' => 'Malware scan clean.',
                    'retryable' => false,
                );
            }
            return $this->unavailable('Malware scanner returned an unexpected result.');
        }

        if ($host !== '') {
            return $this->scanInet($host, (int) ($cfg['clamav_port'] ?? 3310), $absolutePath, $timeout);
        }

        return array(
            'status' => 'not_configured',
            'provider' => 'clamav',
            'safe_message' => 'Malware scanner is not configured.',
            'retryable' => (bool) ($cfg['malware_scan_required'] ?? false),
        );
    }

    /**
     * @param string $message
     * @return array
     */
    protected function unavailable($message)
    {
        return array(
            'status' => 'scanner_unavailable',
            'provider' => 'clamav',
            'safe_message' => $message,
            'retryable' => true,
        );
    }

    /**
     * Minimal INSTREAM client for clamd.
     *
     * @param string $host
     * @param int    $port
     * @param string $absolutePath
     * @param int    $timeout
     * @return array
     */
    protected function scanInet($host, $port, $absolutePath, $timeout)
    {
        $errno = 0;
        $errstr = '';
        $fp = @fsockopen($host, $port, $errno, $errstr, min(10, max(2, $timeout)));
        if (!$fp) {
            log_message('error', 'ClamAV socket unavailable');
            return $this->unavailable('Malware scanner is temporarily unavailable.');
        }
        stream_set_timeout($fp, $timeout);
        fwrite($fp, "zINSTREAM\0");
        $fh = @fopen($absolutePath, 'rb');
        if (!$fh) {
            fclose($fp);
            return array('status' => 'failed', 'provider' => 'clamav', 'safe_message' => 'File could not be scanned.', 'retryable' => true);
        }
        while (!feof($fh)) {
            $chunk = fread($fh, 8192);
            if ($chunk === false || $chunk === '') {
                break;
            }
            fwrite($fp, pack('N', strlen($chunk)) . $chunk);
        }
        fclose($fh);
        fwrite($fp, pack('N', 0));
        $response = '';
        while (!feof($fp)) {
            $response .= (string) fgets($fp, 4096);
        }
        fclose($fp);
        $responseLower = strtolower($response);
        if (strpos($responseLower, 'found') !== false) {
            return array(
                'status' => 'infected',
                'provider' => 'clamav',
                'threat_name' => 'detected_threat',
                'safe_message' => 'Malware signature detected. File quarantined.',
                'retryable' => false,
            );
        }
        if (strpos($responseLower, 'ok') !== false) {
            return array(
                'status' => 'clean',
                'provider' => 'clamav',
                'safe_message' => 'Malware scan clean.',
                'retryable' => false,
            );
        }
        return $this->unavailable('Malware scanner returned an unexpected result.');
    }
}
