<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * HRMSRecruitmentEmail
 * Dedicated SMTP configuration for Recruitment candidate communications.
 * This does not change the global app/Config/Email.php settings.
 * PHP 7.4 compatible.
 */
class HRMSRecruitmentEmail extends BaseConfig
{
    public $fromEmail = 'sudhaefactorioe@gmail.com';

    public $fromName = 'Efactor HR Team';

    public $replyToEmail = 'sudhaefactorioe@gmail.com';

    public $replyToName = 'Efactor HR Team';

    public $protocol = 'smtp';

    public $SMTPHost = 'smtp.gmail.com';

    public $SMTPUser = 'sudhaefactorioe@gmail.com';

    public $SMTPPass = 'oxsyywryktbcmkgk';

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
     * Keep localhost for AMPPS testing. Change this when candidates must open links externally.
     */
    public $publicBaseUrl = 'http://localhost/index.php';

    /**
     * Candidate form email links default validity.
     */
    public $candidateFormLinkDays = 7;

    /**
     * Helpful for AMPPS/XAMPP local SMTP SSL certificate issues.
     */
    public $SMTPOptions = array(
        'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true,
        ),
    );
}
