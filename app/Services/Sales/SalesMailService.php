<?php

namespace App\Services\Sales;

/**
 * Outbound Sales mail — same working SMTP path as Procurement RFQ/PO.
 * PHP 7.4 compatible.
 */
class SalesMailService
{
    public function sendHtml($brandId, $toEmail, $subject, $html, $altText = '', array $attachments = array(), array $fromOverride = array())
    {
        $toEmail = SalesEmailNormalizer::normalize($toEmail);
        if ($toEmail === '') {
            return array(
                'success' => false,
                'message' => 'Customer email is missing or invalid.',
            );
        }

        $brandId = (int) $brandId;
        $errors = array();

        try {
            $channel = new SalesEmailChannelService();
            $mailbox = $channel->mailboxByBrand($brandId);
            if ($mailbox && !empty($mailbox['smtp_host']) && !empty($mailbox['credential_configured'])) {
                $result = $this->sendViaMailbox($mailbox, $toEmail, $subject, $html, $altText, $attachments, $fromOverride);
                if (!empty($result['success'])) {
                    return $result;
                }
                $errors[] = (string) ($result['message'] ?? 'Sales mailbox SMTP failed.');
            }
        } catch (\Throwable $e) {
            $errors[] = $e->getMessage();
        }

        // 1) Exact Procurement path (DB SMTP + heal + identity) — this is what vendors already receive.
        try {
            $settings = new \App\Models\Procurement\ProcurementSettingsModel();
            if ($brandId <= 0) {
                $brandId = $this->firstProcurementBrandId();
            }
            $identity = $settings->resolvedMailIdentity($brandId);
            if (!empty($fromOverride['from_name'])) {
                $identity['from_name'] = (string) $fromOverride['from_name'];
                $identity['reply_to_name'] = (string) $fromOverride['from_name'];
            }
            $result = $settings->dispatchMail(
                $brandId,
                $toEmail,
                $subject,
                $html,
                $altText,
                null,
                $identity,
                array(),
                $attachments
            );
            if (!empty($result['success'])) {
                log_message('info', 'Sales emailed {email} via Procurement SMTP (brand {brand})', array(
                    'email' => $toEmail,
                    'brand' => $brandId,
                ));
                return $result;
            }
            $errors[] = (string) ($result['message'] ?? 'Procurement SMTP send failed.');
        } catch (\Throwable $e) {
            $errors[] = $e->getMessage();
        }

        // 2) Optional dedicated Sales SMTP env (only when fully set).
        $envHost = $this->envValue('SALES_SMTP_HOST');
        $envUser = $this->envValue('SALES_SMTP_USER');
        $envPass = $this->envValue('SALES_SMTP_PASS');
        if ($envHost !== '' && $envUser !== '' && $envPass !== '') {
            $identity = $this->envIdentity();
            if (!empty($fromOverride['from_name'])) {
                $identity['from_name'] = (string) $fromOverride['from_name'];
                $identity['reply_to_name'] = (string) $fromOverride['from_name'];
            }
            $result = $this->dispatch($this->envSmtpConfig(), $identity, $toEmail, $subject, $html, $altText, $attachments);
            if (!empty($result['success'])) {
                return $result;
            }
            $errors[] = (string) ($result['message'] ?? 'SALES_SMTP send failed.');
        }

        // 3) Hardcoded ProcurementEmail.php fallback (same Gmail mailbox file used by Procurement).
        try {
            $cfg = new \Config\ProcurementEmail();
            $identity = array(
                'from_email' => (string) $cfg->fromEmail,
                'from_name' => (string) (!empty($fromOverride['from_name']) ? $fromOverride['from_name'] : ($cfg->fromName ?: 'Sales')),
                'reply_to_email' => (string) $cfg->fromEmail,
                'reply_to_name' => (string) (!empty($fromOverride['from_name']) ? $fromOverride['from_name'] : ($cfg->fromName ?: 'Sales')),
            );
            // Force From = SMTP user (Gmail requirement), keep salesperson as Reply-To name.
            if (strcasecmp((string) $cfg->fromEmail, (string) $cfg->SMTPUser) !== 0) {
                $identity['from_email'] = (string) $cfg->SMTPUser;
                $identity['reply_to_email'] = (string) $cfg->fromEmail;
            }
            $result = $this->dispatch(
                $this->configFromProcurementEmail($cfg),
                $identity,
                $toEmail,
                $subject,
                $html,
                $altText,
                $attachments
            );
            if (!empty($result['success'])) {
                return $result;
            }
            $errors[] = (string) ($result['message'] ?? 'Procurement mailbox send failed.');
        } catch (\Throwable $e) {
            $errors[] = $e->getMessage();
        }

        $message = $errors ? $errors[0] : 'Unable to send the quotation email.';
        log_message('error', 'Sales mail failed for {email}: {msg}', array(
            'email' => $toEmail,
            'msg' => $message,
        ));
        return array(
            'success' => false,
            'message' => $message,
        );
    }

    public function sendViaMailbox(array $mailbox, $toEmail, $subject, $html, $altText = '', array $attachments = array(), array $fromOverride = array())
    {
        $channel = new SalesEmailChannelService();
        return $this->dispatch(
            $channel->smtpConfig($mailbox),
            $channel->identity($mailbox, $fromOverride),
            $toEmail,
            $subject,
            $html,
            $altText,
            $attachments
        );
    }

    public function publicBaseUrl($brandId = 0)
    {
        $env = $this->envValue('SALES_PUBLIC_BASE_URL');
        if ($env !== '' && !$this->isLocalPlaceholder($env)) {
            return rtrim($env, '/');
        }

        try {
            $settings = new \App\Models\Procurement\ProcurementSettingsModel();
            $base = trim((string) $settings->publicBaseUrl((int) $brandId));
            if ($base !== '' && !$this->isLocalPlaceholder($base)) {
                return rtrim($base, '/');
            }
        } catch (\Throwable $e) {
        }

        $live = $this->requestBaseUrl();
        if ($live !== '') {
            return rtrim($live, '/');
        }

        try {
            $cfg = new \Config\ProcurementEmail();
            $base = isset($cfg->publicBaseUrl) ? trim((string) $cfg->publicBaseUrl) : '';
            if ($base !== '') {
                return rtrim($base, '/');
            }
        } catch (\Throwable $e) {
        }

        return rtrim((string) site_url(), '/');
    }

    public function publicQuoteUrl($token, $brandId = 0)
    {
        $token = trim((string) $token);
        return $this->publicBaseUrl($brandId) . '/sales/quotation/public/' . rawurlencode($token);
    }

    public function publicProformaUrl($token, $brandId = 0)
    {
        $token = trim((string) $token);
        return $this->publicBaseUrl($brandId) . '/sales/proforma/public/' . rawurlencode($token);
    }

    protected function firstProcurementBrandId()
    {
        try {
            $db = \Config\Services::database();
            if ($db->tableExists('proc_company_settings')) {
                $row = $db->table('proc_company_settings')
                    ->select('brand_id')
                    ->where('smtp_host !=', '')
                    ->where('smtp_user !=', '')
                    ->where('smtp_pass !=', '')
                    ->orderBy('brand_id', 'ASC')
                    ->get(1)
                    ->getRowArray();
                if (!empty($row['brand_id'])) {
                    return (int) $row['brand_id'];
                }
                $any = $db->table('proc_company_settings')->select('brand_id')->orderBy('brand_id', 'ASC')->get(1)->getRowArray();
                if (!empty($any['brand_id'])) {
                    return (int) $any['brand_id'];
                }
            }
        } catch (\Throwable $e) {
        }
        return 1;
    }

    protected function isLocalPlaceholder($url)
    {
        $url = strtolower(trim((string) $url));
        if ($url === '') {
            return true;
        }
        return (strpos($url, '://localhost') !== false || strpos($url, '://127.0.0.1') !== false);
    }

    protected function requestBaseUrl()
    {
        try {
            if (function_exists('site_url')) {
                $site = rtrim((string) site_url(), '/');
                if ($site !== '' && !$this->isLocalPlaceholder($site)) {
                    return $site;
                }
                // Even on localhost AMPPS, use the live request host so Accept links open.
                if ($site !== '') {
                    return $site;
                }
            }
        } catch (\Throwable $e) {
        }

        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
        $host = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
        if ($host === '') {
            return '';
        }
        $scheme = $https ? 'https' : 'http';
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $basePath = rtrim(str_replace('\\', '/', dirname($script)), '/');
        if (substr($basePath, -10) === '/public') {
            $basePath = substr($basePath, 0, -7);
        }
        if ($basePath === '/' || $basePath === '\\' || $basePath === '.') {
            $basePath = '';
        }
        return $scheme . '://' . $host . $basePath . '/index.php';
    }

    protected function dispatch(array $smtp, array $identity, $toEmail, $subject, $html, $altText, array $attachments = array())
    {
        $from = trim((string) ($identity['from_email'] ?? ''));
        $smtpUser = trim((string) ($smtp['SMTPUser'] ?? ''));
        if ($from === '' || empty($smtp['SMTPHost']) || $smtpUser === '' || trim((string) ($smtp['SMTPPass'] ?? '')) === '') {
            return array(
                'success' => false,
                'message' => 'Sales email is not configured. Use the same Procurement SMTP settings.',
            );
        }
        // Gmail rejects mismatched From — force SMTP user.
        if (strcasecmp($from, $smtpUser) !== 0) {
            $identity['reply_to_email'] = $from;
            $identity['from_email'] = $smtpUser;
            $from = $smtpUser;
        }

        $email = \Config\Services::email(null, false);
        $email->initialize($smtp);
        $email->clear(true);
        $fromName = (string) ($identity['from_name'] ?? 'Sales');
        $email->setFrom($from, $fromName);
        $reply = trim((string) ($identity['reply_to_email'] ?? $from));
        $email->setReplyTo($reply, (string) ($identity['reply_to_name'] ?? $fromName));
        $email->setTo($toEmail);
        $email->setSubject((string) $subject);
        $email->setMailType('html');
        $email->setMessage((string) $html);
        if ($altText !== '' && method_exists($email, 'setAltMessage')) {
            $email->setAltMessage((string) $altText);
        }
        $attached = $this->attachFiles($email, $attachments);

        $sent = $email->send(false);
        if (!$sent && $attached > 0) {
            $email->clear(true);
            $email->setFrom($from, $fromName);
            $email->setReplyTo($reply, (string) ($identity['reply_to_name'] ?? $fromName));
            $email->setTo($toEmail);
            $email->setSubject((string) $subject);
            $email->setMailType('html');
            $email->setMessage((string) $html);
            if ($altText !== '' && method_exists($email, 'setAltMessage')) {
                $email->setAltMessage((string) $altText);
            }
            $sent = $email->send(false);
        }
        if (!$sent) {
            $port = (int) ($smtp['SMTPPort'] ?? 0);
            $crypto = strtolower(trim((string) ($smtp['SMTPCrypto'] ?? '')));
            if ($port === 587 || $crypto === 'tls') {
                $retry = $smtp;
                $retry['SMTPPort'] = 465;
                $retry['SMTPCrypto'] = 'ssl';
                $email->initialize($retry);
                $email->clear(true);
                $email->setFrom($from, $fromName);
                $email->setReplyTo($reply, (string) ($identity['reply_to_name'] ?? $fromName));
                $email->setTo($toEmail);
                $email->setSubject((string) $subject);
                $email->setMailType('html');
                $email->setMessage((string) $html);
                if ($altText !== '' && method_exists($email, 'setAltMessage')) {
                    $email->setAltMessage((string) $altText);
                }
                $sent = $email->send(false);
            }
        }

        if (!$sent) {
            $debug = method_exists($email, 'printDebugger')
                ? (string) $email->printDebugger(array('headers', 'subject'))
                : 'SMTP send failed.';
            log_message('error', 'Sales SMTP failed for {email}: {debug}', array(
                'email' => $toEmail,
                'debug' => $debug,
            ));
            return array(
                'success' => false,
                'message' => $this->friendlySmtpError($debug),
            );
        }

        $email->clear(true);
        log_message('info', 'Sales quotation emailed to {email}', array('email' => $toEmail));
        return array(
            'success' => true,
            'message' => 'Email sent.',
            'data' => array(
                'recipient' => $toEmail,
                'from_email' => $from,
                'from_name' => $fromName,
            ),
        );
    }

    protected function attachFiles($email, array $attachments)
    {
        $count = 0;
        foreach ($attachments as $path) {
            $path = (string) $path;
            if ($path === '' || !is_file($path)) {
                continue;
            }
            if (method_exists($email, 'attach')) {
                $email->attach($path, 'attachment', basename($path));
                $count++;
            }
        }
        return $count;
    }

    protected function envValue($key)
    {
        $val = '';
        if (function_exists('env')) {
            $raw = env($key, '');
            $val = ($raw === false || $raw === null) ? '' : trim((string) $raw);
        }
        if ($val === '' || strtolower($val) === 'false') {
            $fromGet = getenv($key);
            $val = ($fromGet === false || $fromGet === null || strtolower((string) $fromGet) === 'false')
                ? ''
                : trim((string) $fromGet);
        }
        return $val;
    }

    protected function envSmtpConfig()
    {
        $port = (int) ($this->envValue('SALES_SMTP_PORT') ?: 587);
        $crypto = strtolower(trim((string) ($this->envValue('SALES_SMTP_CRYPTO') ?: 'tls')));
        return array(
            'protocol' => 'smtp',
            'SMTPHost' => $this->envValue('SALES_SMTP_HOST'),
            'SMTPUser' => $this->envValue('SALES_SMTP_USER'),
            'SMTPPass' => preg_replace('/\s+/', '', $this->envValue('SALES_SMTP_PASS')),
            'SMTPPort' => $port > 0 ? $port : 587,
            'SMTPTimeout' => 20,
            'SMTPKeepAlive' => false,
            'SMTPCrypto' => $crypto !== '' ? $crypto : 'tls',
            'SMTPAuth' => true,
            'mailType' => 'html',
            'charset' => 'UTF-8',
            'wordWrap' => true,
            'wrapChars' => 76,
            'validate' => false,
            'priority' => 3,
            'CRLF' => "\r\n",
            'newline' => "\r\n",
            'SMTPOptions' => array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ),
            ),
        );
    }

    protected function envIdentity()
    {
        $from = trim((string) ($this->envValue('SALES_SMTP_FROM') ?: $this->envValue('SALES_SMTP_USER')));
        $name = trim((string) ($this->envValue('SALES_SMTP_FROM_NAME') ?: 'Sales'));
        return array(
            'from_email' => $from,
            'from_name' => $name !== '' ? $name : 'Sales',
            'reply_to_email' => $from,
            'reply_to_name' => $name !== '' ? $name : 'Sales',
        );
    }

    protected function configFromProcurementEmail($cfg)
    {
        $config = array(
            'protocol' => 'smtp',
            'SMTPAuth' => true,
            'SMTPHost' => $cfg->SMTPHost,
            'SMTPUser' => $cfg->SMTPUser,
            'SMTPPass' => preg_replace('/\s+/', '', (string) $cfg->SMTPPass),
            'SMTPPort' => $cfg->SMTPPort,
            'SMTPTimeout' => $cfg->SMTPTimeout,
            'SMTPKeepAlive' => $cfg->SMTPKeepAlive,
            'SMTPCrypto' => $cfg->SMTPCrypto,
            'mailType' => $cfg->mailType,
            'charset' => $cfg->charset,
            'wordWrap' => $cfg->wordWrap,
            'wrapChars' => $cfg->wrapChars,
            'validate' => $cfg->validate,
            'priority' => $cfg->priority,
            'CRLF' => $cfg->CRLF,
            'newline' => $cfg->newline,
        );
        if (isset($cfg->SMTPOptions) && is_array($cfg->SMTPOptions)) {
            $config['SMTPOptions'] = $cfg->SMTPOptions;
        }
        return $config;
    }

    protected function friendlySmtpError($debug)
    {
        $debug = trim((string) $debug);
        if ($debug === '') {
            return 'Unable to send the quotation email.';
        }
        if (stripos($debug, 'authenticate') !== false || stripos($debug, 'Username and Password') !== false) {
            return 'SMTP login failed. Check the Procurement mailbox password (same account used for vendor emails).';
        }
        if (stripos($debug, 'Could not connect') !== false || stripos($debug, 'fsockopen') !== false) {
            return 'Could not reach the mail server. Check SMTP host and port.';
        }
        return 'Unable to send the quotation email.';
    }
}
