<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * SMTP used by AMS procurement RFQ / PO emails.
 * Secrets MUST come from environment / secret storage — never commit passwords.
 * PHP 7.4 compatible.
 */
class AssetManagementEmail extends BaseConfig
{
    public $fromEmail = '';
    public $fromName = 'Asset Management';

    public $protocol = 'smtp';
    public $SMTPHost = 'smtp.gmail.com';
    public $SMTPUser = '';
    public $SMTPPass = '';
    public $SMTPPort = 587;
    public $SMTPTimeout = 20;
    public $SMTPKeepAlive = false;
    public $SMTPCrypto = 'tls';

    public $mailType = 'html';
    public $charset = 'UTF-8';
    public $wordWrap = true;
    public $wrapChars = 76;
    public $validate = false;
    public $priority = 3;
    public $CRLF = "\r\n";
    public $newline = "\r\n";

    public $publicBaseUrl = '';

    /**
     * Production default: verify TLS.
     * Local development may set AMS_SMTP_INSECURE_TLS=1 to relax verification.
     */
    public $SMTPOptions = array(
        'ssl' => array(
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
        ),
    );

    public function __construct()
    {
        parent::__construct();

        $this->fromEmail = $this->env('AMS_SMTP_FROM_EMAIL', $this->env('AMS_SMTP_USER', ''));
        $this->fromName = $this->env('AMS_SMTP_FROM_NAME', 'Asset Management');
        $this->SMTPHost = $this->env('AMS_SMTP_HOST', 'smtp.gmail.com');
        $this->SMTPUser = $this->env('AMS_SMTP_USER', '');
        $this->SMTPPass = $this->env('AMS_SMTP_PASS', '');
        $port = (int) $this->env('AMS_SMTP_PORT', '587');
        if ($port > 0) {
            $this->SMTPPort = $port;
        }
        $this->publicBaseUrl = $this->env('AMS_PUBLIC_BASE_URL', $this->env('app.baseURL', ''));

        $insecure = $this->env('AMS_SMTP_INSECURE_TLS', '');
        if ($insecure === '1' || strtolower($insecure) === 'true') {
            $this->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ),
            );
        }
    }

    /**
     * @param string $key
     * @param string $default
     * @return string
     */
    protected function env($key, $default = '')
    {
        $value = getenv($key);
        if ($value === false || $value === null || $value === '') {
            $value = $_ENV[$key] ?? $_SERVER[$key] ?? null;
        }
        if ($value === false || $value === null || $value === '') {
            return (string) $default;
        }
        return trim((string) $value);
    }
}
