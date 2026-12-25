<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * ProcurementEmail
 * Separate email config only for Procurement RFQ emails.
 * This will not affect app/Config/Email.php.
 * PHP 7.4.33 compatible.
 */
class ProcurementEmail extends BaseConfig
{
    public $fromEmail = 'factorenovations23@gmail.com';

    public $fromName = 'efactor.tech';

    public $protocol = 'smtp';

    public $SMTPHost = 'smtp.gmail.com';

    public $SMTPUser = 'factorenovations23@gmail.com';

    public $SMTPPass = 'mwprgbszqrdavlch';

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

    public $BCCBatchMode = false;

    public $BCCBatchSize = 200;

    /**
     * Keep empty for local testing.
     *
     * If vendors need to open quotation links from outside your local system,
     * add your live base URL here.
     *
     * Example:
     * public $publicBaseUrl = 'https://yourdomain.com/index.php';
     */
    public $publicBaseUrl = 'http://localhost/index.php';

    /**
     * Vendor invoice upload links remain valid for this many days.
     * The model currently creates 21-day links to match this setting.
     */
    public $invoiceUploadLinkDays = 21;

    /**
     * Helpful for AMPPS/XAMPP local SMTP SSL certificate issues.
     */
    public $SMTPOptions = array(
        'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        )
    );
}