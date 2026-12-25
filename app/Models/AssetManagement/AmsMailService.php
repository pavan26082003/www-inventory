<?php

namespace App\Models\AssetManagement;

/**
 * Sends AMS procurement emails.
 * Priority: AMS Settings (DB) → AssetManagementEmail.php (env-based SMTP).
 * PHP 7.4 compatible.
 */
class AmsMailService
{
    /**
     * @param string $toEmail
     * @param string $subject
     * @param string $html
     * @param string $altText
     * @param int    $brandId   Required explicit brand context (no Brand 1 fallback).
     * @param array  $options   Optional: public_email => true to enforce production public URL rules.
     * @return array{success:bool,message:string}
     */
    public function send($toEmail, $subject, $html, $altText = '', $brandId = 0, array $options = array())
    {
        $toEmail = trim((string) $toEmail);
        if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'Recipient email is invalid.');
        }

        $brandId = (int) $brandId;
        if ($brandId <= 0) {
            try {
                $brandId = (int) session()->get('asset_management_brand_id');
            } catch (\Throwable $e) {
                $brandId = 0;
            }
        }
        if ($brandId <= 0) {
            return array(
                'success' => false,
                'message' => 'Brand context is required to send Asset Management email.',
            );
        }

        $isPublicEmail = !empty($options['public_email']) || !empty($options['vendor_email']);
        if ($isPublicEmail) {
            $urlCheck = $this->assertPublicBaseUrlAllowed($brandId);
            if (empty($urlCheck['success'])) {
                return $urlCheck;
            }
        }

        $smtp = null;
        try {
            $smtp = (new AmsEmailSettingsModel())->resolveSmtp($brandId);
        } catch (\Throwable $e) {
            log_message('error', 'AMS resolveSmtp: {m}', array('m' => $e->getMessage()));
        }

        if (is_array($smtp) && trim((string) ($smtp['SMTPHost'] ?? '')) !== ''
            && trim((string) ($smtp['SMTPUser'] ?? '')) !== ''
            && trim((string) ($smtp['SMTPPass'] ?? '')) !== '') {
            return $this->sendWithSmtp($toEmail, $subject, $html, $altText, $smtp);
        }

        return $this->sendWithConfig($toEmail, $subject, $html, $altText);
    }

    /**
     * Vendor / public portal emails must not use empty or localhost public URLs on a real production host.
     * Local AMPPS / localhost installs are allowed so RFQ and PO links can be emailed while developing.
     *
     * @param int $brandId
     * @return array{success:bool,message:string}
     */
    public function assertPublicBaseUrlAllowed($brandId = 0)
    {
        $base = $this->resolvePublicBaseUrl((int) $brandId);
        $base = trim((string) $base);
        if ($base === '') {
            return array(
                'success' => false,
                'message' => 'Public base URL is not configured. Set Public site URL in Settings → Email & SMTP, then send RFQ again.',
            );
        }

        if ($this->isProductionEnvironment() && $this->publicUrlLooksLocal($base)) {
            return array(
                'success' => false,
                'message' => 'Public base URL must not be empty or point to localhost in production.',
            );
        }

        return array('success' => true, 'message' => 'OK');
    }

    /**
     * @param int $brandId
     * @return string
     */
    protected function resolvePublicBaseUrl($brandId = 0)
    {
        $brandId = (int) $brandId;
        if ($brandId > 0) {
            try {
                $row = (new AmsEmailSettingsModel())->getForBrand($brandId);
                if (is_array($row) && trim((string) ($row['public_base_url'] ?? '')) !== '') {
                    return rtrim(trim((string) $row['public_base_url']), '/');
                }
            } catch (\Throwable $e) {
            }
        }
        try {
            $cfg = config('AssetManagementEmail');
            if ($cfg && trim((string) ($cfg->publicBaseUrl ?? '')) !== '') {
                return rtrim(trim((string) $cfg->publicBaseUrl), '/');
            }
        } catch (\Throwable $e) {
        }
        try {
            $site = rtrim((string) site_url(), '/');
            if ($site !== '') {
                return $site;
            }
        } catch (\Throwable $e) {
        }
        return '';
    }

    /**
     * True only for a real production host. Localhost AMPPS is treated as development
     * even if CI ENVIRONMENT is set to production.
     *
     * @return bool
     */
    protected function isProductionEnvironment()
    {
        if ($this->isLocalRuntime()) {
            return false;
        }
        $env = '';
        if (defined('ENVIRONMENT')) {
            $env = strtolower((string) ENVIRONMENT);
        }
        if ($env === '') {
            $ciEnv = getenv('CI_ENVIRONMENT');
            if ($ciEnv === false || $ciEnv === null || $ciEnv === '') {
                $ciEnv = $_ENV['CI_ENVIRONMENT'] ?? $_SERVER['CI_ENVIRONMENT'] ?? '';
            }
            $env = strtolower(trim((string) $ciEnv));
        }
        return $env === 'production';
    }

    /**
     * @return bool
     */
    protected function isLocalRuntime()
    {
        $candidates = array(
            (string) ($_SERVER['HTTP_HOST'] ?? ''),
            (string) ($_SERVER['SERVER_NAME'] ?? ''),
        );
        try {
            $candidates[] = (string) site_url();
        } catch (\Throwable $e) {
        }
        foreach ($candidates as $value) {
            $value = strtolower(trim($value));
            if ($value === '') {
                continue;
            }
            if (strpos($value, 'localhost') !== false || strpos($value, '127.0.0.1') !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param string $url
     * @return bool
     */
    protected function publicUrlLooksLocal($url)
    {
        $url = strtolower(trim((string) $url));
        if ($url === '') {
            return true;
        }
        return (strpos($url, 'localhost') !== false) || (strpos($url, '127.0.0.1') !== false);
    }

    protected function sendWithSmtp($toEmail, $subject, $html, $altText, array $smtp)
    {
        $host = trim((string) ($smtp['SMTPHost'] ?? ''));
        $user = trim((string) ($smtp['SMTPUser'] ?? ''));
        $pass = preg_replace('/\s+/', '', trim((string) ($smtp['SMTPPass'] ?? '')));
        $from = trim((string) ($smtp['fromEmail'] ?? $user));
        $fromName = trim((string) ($smtp['fromName'] ?? 'Asset Management'));

        if ($host === '' || $user === '' || $pass === '') {
            return array(
                'success' => false,
                'message' => 'SMTP is not configured. Open Asset Management → Settings → Email & SMTP.',
            );
        }

        $transport = array(
            'protocol' => 'smtp',
            'SMTPHost' => $host,
            'SMTPUser' => $user,
            'SMTPPass' => $pass,
            'SMTPPort' => (int) ($smtp['SMTPPort'] ?? 587) ?: 587,
            'SMTPTimeout' => (int) ($smtp['SMTPTimeout'] ?? 20) ?: 20,
            'SMTPKeepAlive' => (bool) ($smtp['SMTPKeepAlive'] ?? false),
            'SMTPCrypto' => (string) ($smtp['SMTPCrypto'] ?? 'tls'),
            'mailType' => 'html',
            'charset' => 'UTF-8',
            'wordWrap' => true,
            'newline' => "\r\n",
            'CRLF' => "\r\n",
        );
        if (!empty($smtp['SMTPOptions']) && is_array($smtp['SMTPOptions'])) {
            $transport['SMTPOptions'] = $smtp['SMTPOptions'];
        }

        try {
            $email = \Config\Services::email(null, false);
            $email->initialize($transport);
            $email->clear(true);
            $email->setFrom($from !== '' ? $from : $user, $fromName !== '' ? $fromName : 'Asset Management');
            $email->setReplyTo($from !== '' ? $from : $user, $fromName !== '' ? $fromName : 'Asset Management');
            $email->setTo($toEmail);
            $email->setSubject((string) $subject);
            $email->setMailType('html');
            $email->setMessage((string) $html);
            if ($altText !== '' && method_exists($email, 'setAltMessage')) {
                $email->setAltMessage((string) $altText);
            }

            if (!$email->send(false)) {
                $debug = (string) $email->printDebugger(array('headers', 'subject'));
                return array('success' => false, 'message' => $this->friendlyError($debug));
            }

            $email->clear(true);
            return array('success' => true, 'message' => 'Email sent.');
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $this->friendlyError($e->getMessage()));
        }
    }

    protected function sendWithConfig($toEmail, $subject, $html, $altText = '')
    {
        $cfg = $this->resolveConfig();
        return $this->sendWithSmtp($toEmail, $subject, $html, $altText, array(
            'fromEmail' => $cfg->fromEmail ?? '',
            'fromName' => $cfg->fromName ?? 'Asset Management',
            'SMTPHost' => $cfg->SMTPHost ?? '',
            'SMTPUser' => $cfg->SMTPUser ?? '',
            'SMTPPass' => $cfg->SMTPPass ?? '',
            'SMTPPort' => $cfg->SMTPPort ?? 587,
            'SMTPCrypto' => $cfg->SMTPCrypto ?? 'tls',
            'SMTPTimeout' => $cfg->SMTPTimeout ?? 20,
            'SMTPKeepAlive' => $cfg->SMTPKeepAlive ?? false,
            'SMTPOptions' => $cfg->SMTPOptions ?? array(),
        ));
    }

    /**
     * Prefer AssetManagementEmail (env-based). ProcurementEmail is legacy fallback only.
     */
    protected function resolveConfig()
    {
        try {
            $ams = config('AssetManagementEmail');
            if ($ams && trim((string) ($ams->SMTPUser ?? '')) !== '' && trim((string) ($ams->SMTPPass ?? '')) !== '') {
                return $ams;
            }
        } catch (\Throwable $e) {
            // continue
        }

        try {
            $proc = config('ProcurementEmail');
            if ($proc && trim((string) ($proc->SMTPUser ?? '')) !== '' && trim((string) ($proc->SMTPPass ?? '')) !== '') {
                return $proc;
            }
        } catch (\Throwable $e) {
            // continue
        }

        if (class_exists('\\Config\\AssetManagementEmail')) {
            return new \Config\AssetManagementEmail();
        }

        return (object) array(
            'fromEmail' => '',
            'fromName' => 'Asset Management',
            'SMTPHost' => '',
            'SMTPUser' => '',
            'SMTPPass' => '',
            'SMTPPort' => 587,
            'SMTPCrypto' => 'tls',
            'SMTPTimeout' => 20,
            'SMTPKeepAlive' => false,
            'SMTPOptions' => array(),
        );
    }

    protected function friendlyError($raw)
    {
        $raw = strtolower((string) $raw);
        if (strpos($raw, 'authenticate') !== false || strpos($raw, 'username and password') !== false) {
            return 'SMTP authentication failed. For Gmail use an App Password and match Sender Email to SMTP Username (Settings → Email & SMTP).';
        }
        if (strpos($raw, 'connect') !== false || strpos($raw, 'timed out') !== false) {
            return 'Could not connect to SMTP. Check host, port, and encryption (tls/ssl).';
        }
        if (trim($raw) === '') {
            return 'Email could not be sent. Check Asset Management → Settings → Email & SMTP.';
        }
        return 'Email could not be sent. Check Settings → Email & SMTP.';
    }
}
