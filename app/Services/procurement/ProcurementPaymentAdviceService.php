<?php

namespace App\Services\procurement;

use Config\Services;

/**
 * Payment advice generation and vendor email after Finance bank success.
 * Procurement owns vendor communication; Finance owns payment truth.
 */
class ProcurementPaymentAdviceService
{
    public static function afterFinancePaymentSuccess($invoiceId, $brandId, array $bankHint = array(), $userId = 0, $autoAttempt = true)
    {
        $invoiceId = (int) $invoiceId;
        $brandId = (int) $brandId;
        if ($invoiceId <= 0) {
            return array('success' => false, 'message' => 'Invoice id required.');
        }

        $invoice = self::fetchInvoice($invoiceId, $brandId);
        if (empty($invoice['id'])) {
            return array('success' => false, 'message' => 'Invoice not found.');
        }

        if (strtolower(trim((string) ($invoice['finance_payment_status'] ?? ''))) !== 'paid') {
            return array('success' => false, 'message' => 'Invoice is not paid.');
        }

        $advice = self::generatePaymentAdvice($invoice, $bankHint);
        if (empty($advice['success'])) {
            return $advice;
        }

        $invoice = self::fetchInvoice($invoiceId, $brandId);
        $result = array('success' => true, 'advice' => $advice, 'auto_send' => null);

        if ($autoAttempt && self::isAutoSendEnabled($brandId, $invoice)) {
            $mailStatus = strtolower(trim((string) ($invoice['vendor_payment_mail_status'] ?? 'not_sent')));
            if (!in_array($mailStatus, array('sent', 'resent'), true)) {
                $result['auto_send'] = self::sendPaymentAdviceEmail($invoice, 'auto', (int) $userId);
            }
        }

        self::syncMirPaymentAdviceStatus($invoiceId, $invoice);

        return $result;
    }

    public static function validateSend(array $invoice, $sendMode = 'manual')
    {
        $reasons = array();
        $payStatus = strtolower(trim((string) ($invoice['finance_payment_status'] ?? '')));
        if ($payStatus !== 'paid') {
            $reasons[] = 'Cannot send: payment is not paid.';
        }

        $email = trim((string) \App\Services\procurement\ProcurementVendorContactService::resolveEmail($invoice));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $reasons[] = 'Cannot send: vendor email missing.';
        }

        $ref = trim((string) ($invoice['payment_reference_no'] ?? ($invoice['finance_payment_ref'] ?? '')));
        if ($ref === '') {
            $reasons[] = 'Cannot send: payment reference missing.';
        }

        $adviceStatus = strtolower(trim((string) ($invoice['payment_advice_status'] ?? 'not_generated')));
        if (!in_array($adviceStatus, array('generated', 'ready_to_send', 'sent', 'failed'), true)) {
            $reasons[] = 'Cannot send: payment advice not generated.';
        }

        if (self::isSensitiveBankDocument($invoice)) {
            $reasons[] = 'Cannot send: sensitive bank document attached.';
        }

        $mailStatus = strtolower(trim((string) ($invoice['vendor_payment_mail_status'] ?? 'not_sent')));
        if ($sendMode === 'manual' && in_array($mailStatus, array('sent', 'resent'), true)) {
            $reasons[] = 'Cannot send: payment advice already sent. Use Resend.';
        }

        return array(
            'can_send' => empty($reasons),
            'reasons' => $reasons,
            'message' => empty($reasons) ? '' : implode(' ', $reasons),
        );
    }

    public static function buildEmailPreview(array $invoice)
    {
        $validation = self::validateSend($invoice, 'preview');
        $email = \App\Services\procurement\ProcurementVendorContactService::resolveEmail($invoice);
        $subject = 'Payment Advice for Invoice ' . ($invoice['invoice_no'] ?? '') . ' / PO ' . ($invoice['po_no'] ?? '');
        $body = self::paymentAdviceEmailHtml($invoice);
        $attachments = self::safeAttachments($invoice);

        return array(
            'success' => true,
            'preview' => array(
                'to_email' => $email,
                'cc_email' => '',
                'subject' => $subject,
                'body_html' => $body,
                'payment_details' => array(
                    'invoice_no' => (string) ($invoice['invoice_no'] ?? ''),
                    'po_no' => (string) ($invoice['po_no'] ?? ''),
                    'paid_amount' => (float) ($invoice['paid_amount'] ?? ($invoice['total_amount'] ?? 0)),
                    'payment_date' => (string) ($invoice['finance_paid_at'] ?? ''),
                    'payment_mode' => 'Bank Transfer',
                    'payment_reference_no' => (string) ($invoice['payment_reference_no'] ?? ''),
                ),
                'attachments' => $attachments,
                'warnings' => $validation['reasons'],
                'can_send' => $validation['can_send'],
            ),
        );
    }

    public static function sendPaymentAdviceEmail(array $invoice, $sendMode = 'manual', $userId = 0)
    {
        $sendMode = in_array($sendMode, array('manual', 'auto', 'resend'), true) ? $sendMode : 'manual';
        $validationMode = $sendMode === 'resend' ? 'resend' : ($sendMode === 'auto' ? 'auto' : 'manual');
        $validation = self::validateSend($invoice, $validationMode === 'resend' ? 'resend' : 'manual');
        if ($sendMode === 'resend') {
            if (strtolower(trim((string) ($invoice['finance_payment_status'] ?? ''))) !== 'paid') {
                return array('success' => false, 'message' => 'Cannot resend: payment is not paid.');
            }
            $email = \App\Services\procurement\ProcurementVendorContactService::resolveEmail($invoice);
            if ($email === '') {
                return array('success' => false, 'message' => 'Cannot resend: vendor email missing.');
            }
            if (self::isSensitiveBankDocument($invoice)) {
                return array('success' => false, 'message' => 'Cannot resend: sensitive bank document attached.');
            }
        } elseif (!$validation['can_send']) {
            return array('success' => false, 'message' => $validation['message']);
        }

        try {
            // #region agent log
            self::debugLog('A', 'ProcurementPaymentAdviceService::sendPaymentAdviceEmail', 'send_start', array(
                'invoice_id' => (int) ($invoice['id'] ?? 0),
                'send_mode' => $sendMode,
                'class_exists' => class_exists(\Config\ProcurementEmail::class, false),
                'config_helper' => function_exists('config'),
                'apppath_defined' => defined('APPPATH'),
            ));
            // #endregion
            $mailSetup = self::resolveMailTransportAndIdentity((int) ($invoice['brand_id'] ?? 1));
            // #region agent log
            self::debugLog('B', 'ProcurementPaymentAdviceService::sendPaymentAdviceEmail', 'mail_setup', array(
                'source' => (string) ($mailSetup['source'] ?? ''),
                'from' => (string) ($mailSetup['from'] ?? ''),
                'has_host' => !empty($mailSetup['transport']['SMTPHost']),
            ));
            // #endregion
            $from = trim((string) ($mailSetup['from'] ?? ''));
            $fromName = trim((string) ($mailSetup['from_name'] ?? 'Procurement'));
            $vendorEmail = \App\Services\procurement\ProcurementVendorContactService::resolveEmail($invoice);
            $routing = \App\Services\procurement\ProcurementVendorContactService::resolveOutboundRecipients($vendorEmail);
            $to = (string) ($routing['to'] ?? $vendorEmail);
            $subject = 'Payment Advice for Invoice ' . ($invoice['invoice_no'] ?? '') . ' / PO ' . ($invoice['po_no'] ?? '');
            if ($from === '') {
                $err = 'Procurement sender email is not configured.';
                $logId = self::logMail($invoice, array(
                    'to_email' => $to,
                    'subject' => $subject,
                    'body_html' => self::paymentAdviceEmailHtml($invoice),
                    'attachments' => self::safeAttachments($invoice),
                    'mail_status' => 'failed',
                    'send_mode' => $sendMode,
                    'sent_by' => (int) $userId,
                    'error_message' => $err,
                ));
                self::updateInvoiceMailStatus((int) $invoice['id'], 'failed', $err, (int) $userId);
                return array('success' => false, 'message' => $err, 'mail_log_id' => $logId, 'mail_status' => 'failed');
            }

            $email = self::createMailer($mailSetup['transport']);
            $email->setFrom($from, $fromName !== '' ? $fromName : 'Procurement');
            $email->setTo($to);
            if (!empty($routing['cc']) && is_array($routing['cc'])) {
                $email->setCC($routing['cc']);
            }
            $email->setSubject($subject);
            $email->setMailType('html');
            $email->setMessage(self::paymentAdviceEmailHtml($invoice));

            foreach (self::safeAttachments($invoice) as $att) {
                if (!empty($att['disk_path']) && is_file($att['disk_path'])) {
                    $email->attach($att['disk_path'], 'attachment', $att['file_name'] ?? basename($att['disk_path']));
                }
            }

            $sent = $email->send(false);
            $debug = $sent ? '' : strip_tags((string) $email->printDebugger(array('headers', 'subject')));
            // #region agent log
            self::debugLog('C', 'ProcurementPaymentAdviceService::sendPaymentAdviceEmail', 'send_result', array(
                'invoice_id' => (int) ($invoice['id'] ?? 0),
                'sent' => (bool) $sent,
                'debug_len' => strlen($debug),
            ));
            // #endregion

            $mailStatus = $sent ? ($sendMode === 'resend' ? 'resent' : 'sent') : 'failed';
            $logId = self::logMail($invoice, array(
                'to_email' => $to,
                'subject' => $subject,
                'body_html' => self::paymentAdviceEmailHtml($invoice),
                'attachments' => self::safeAttachments($invoice),
                'mail_status' => $mailStatus,
                'send_mode' => $sendMode,
                'sent_by' => (int) $userId,
                'error_message' => $sent ? '' : $debug,
            ));

            self::updateInvoiceMailStatus((int) $invoice['id'], $mailStatus, $sent ? '' : $debug, (int) $userId);
            self::syncMirPaymentAdviceStatus((int) $invoice['id'], self::fetchInvoice((int) $invoice['id'], (int) ($invoice['brand_id'] ?? 0)));

            return array(
                'success' => $sent,
                'message' => $sent ? 'Payment advice email sent to vendor.' : self::friendlyEmailError($debug),
                'mail_log_id' => $logId,
                'mail_status' => $mailStatus,
            );
        } catch (\Throwable $e) {
            // #region agent log
            self::debugLog('A', 'ProcurementPaymentAdviceService::sendPaymentAdviceEmail', 'send_exception', array(
                'invoice_id' => (int) ($invoice['id'] ?? 0),
                'error' => $e->getMessage(),
            ));
            // #endregion
            $to = \App\Services\procurement\ProcurementVendorContactService::resolveEmail($invoice);
            $subject = 'Payment Advice for Invoice ' . ($invoice['invoice_no'] ?? '') . ' / PO ' . ($invoice['po_no'] ?? '');
            $logId = self::logMail($invoice, array(
                'to_email' => $to,
                'subject' => $subject,
                'body_html' => self::paymentAdviceEmailHtml($invoice),
                'attachments' => self::safeAttachments($invoice),
                'mail_status' => 'failed',
                'send_mode' => $sendMode,
                'sent_by' => (int) $userId,
                'error_message' => $e->getMessage(),
            ));
            self::updateInvoiceMailStatus((int) $invoice['id'], 'failed', $e->getMessage(), (int) $userId);
            return array('success' => false, 'message' => $e->getMessage(), 'mail_log_id' => $logId, 'mail_status' => 'failed');
        }
    }

    public static function generatePaymentAdvice(array $invoice, array $bankHint = array())
    {
        if (self::isSensitiveBankDocument($invoice)) {
            self::updateAdviceStatus((int) $invoice['id'], 'blocked_sensitive_document');
            return array('success' => false, 'message' => 'Sensitive bank document blocks payment advice generation.');
        }

        $invoiceId = (int) $invoice['id'];
        $adviceNo = 'PA-' . date('Ymd') . '-' . str_pad((string) $invoiceId, 5, '0', STR_PAD_LEFT);
        $dir = self::adviceStorageDir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $fileName = $adviceNo . '.html';
        $diskPath = $dir . DIRECTORY_SEPARATOR . $fileName;
        $html = self::paymentAdviceDocumentHtml($invoice, $bankHint, $adviceNo);
        file_put_contents($diskPath, $html);

        $relative = 'writable/uploads/procurement/payment_advice/' . $fileName;
        $url = self::publicUrlForRelative($relative);

        try {
            $proc = \Config\Procurement_Native_Database::connect();
            $now = date('Y-m-d H:i:s');
            $financeJson = json_encode(array(
                'payment_status' => 'paid',
                'finance_payment_status' => 'paid',
                'payment_reference_no' => (string) ($invoice['payment_reference_no'] ?? ($bankHint['bank_reference_no'] ?? '')),
                'paid_amount' => (float) ($invoice['paid_amount'] ?? ($bankHint['amount'] ?? ($invoice['total_amount'] ?? 0))),
                'paid_at' => (string) ($invoice['finance_paid_at'] ?? ($bankHint['paid_at'] ?? $now)),
                'payment_advice_no' => $adviceNo,
                'payment_advice_status' => 'ready_to_send',
            ));
            $proc->query("UPDATE proc_pm_vendor_invoices SET
                payment_advice_status = 'ready_to_send',
                payment_advice_no = '" . $proc->real_escape_string($adviceNo) . "',
                payment_advice_path = '" . $proc->real_escape_string($relative) . "',
                payment_advice_url = '" . $proc->real_escape_string($url) . "',
                payment_advice_generated_at = '{$now}',
                finance_response_json = '" . $proc->real_escape_string($financeJson) . "',
                updated_at = '{$now}'
                WHERE id = {$invoiceId}");
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }

        return array(
            'success' => true,
            'payment_advice_no' => $adviceNo,
            'payment_advice_path' => $relative,
            'payment_advice_url' => $url,
        );
    }

    public static function isSensitiveBankDocument(array $invoice)
    {
        $json = json_decode((string) ($invoice['finance_response_json'] ?? ''), true);
        if (is_array($json)) {
            if (!empty($json['document_sensitive'])) {
                return true;
            }
            $bankDocType = strtolower(trim((string) ($json['bank_document_type'] ?? ($json['attachment_type'] ?? ''))));
            if (in_array($bankDocType, array('bank_statement_full', 'full_bank_statement', 'bank_statement_full_sensitive', 'sensitive_bank_statement'), true)) {
                return true;
            }
            $bankName = strtolower(trim((string) ($json['bank_document_name'] ?? ($json['bank_attachment_name'] ?? ''))));
            if ($bankName !== '' && strpos($bankName, 'bank statement') !== false && strpos($bankName, 'redacted') === false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Repair paid invoices that missed payment advice or failed vendor mail (e.g. config autoload).
     */
    public static function repairPaidInvoices($brandId, $userId = 0, $autoAttempt = false)
    {
        $brandId = (int) $brandId;
        $repaired = 0;
        $errors = array();
        try {
            $proc = \Config\Procurement_Native_Database::connect();
            $res = $proc->query("SELECT vi.*, po.po_no, v.email, v.vendor_name
                FROM proc_pm_vendor_invoices vi
                LEFT JOIN proc_pm_purchase_orders po ON po.id = vi.po_id
                LEFT JOIN proc_vendors v ON v.id = vi.vendor_id
                WHERE vi.brand_id = {$brandId}
                  AND LOWER(vi.finance_payment_status) = 'paid'
                  AND vi.status != 'deleted'
                  AND (
                    vi.payment_advice_status IS NULL
                    OR vi.payment_advice_status IN ('', 'not_generated', 'blocked_sensitive_document')
                    OR (vi.vendor_payment_mail_status = 'failed')
                  )
                ORDER BY vi.id ASC
                LIMIT 100");
            if (!$res) {
                return array('success' => false, 'message' => 'Repair query failed.', 'repaired' => 0);
            }
            while ($row = $res->fetch_assoc()) {
                $invoiceId = (int) ($row['id'] ?? 0);
                if ($invoiceId <= 0) {
                    continue;
                }
                $adviceStatus = strtolower(trim((string) ($row['payment_advice_status'] ?? 'not_generated')));
                if ($adviceStatus === 'blocked_sensitive_document' && !self::isSensitiveBankDocument($row)) {
                    self::updateAdviceStatus($invoiceId, 'not_generated');
                    $row['payment_advice_status'] = 'not_generated';
                }
                $bankHint = array(
                    'status' => 'paid',
                    'bank_reference_no' => (string) ($row['payment_reference_no'] ?? ''),
                    'amount' => (float) ($row['paid_amount'] ?? ($row['total_amount'] ?? 0)),
                    'paid_at' => (string) ($row['finance_paid_at'] ?? ''),
                );
                $result = self::afterFinancePaymentSuccess($invoiceId, $brandId, $bankHint, (int) $userId, $autoAttempt);
                if (!empty($result['success'])) {
                    $repaired++;
                    if (strtolower(trim((string) ($row['vendor_payment_mail_status'] ?? ''))) === 'failed') {
                        $proc->query("UPDATE proc_pm_vendor_invoices SET vendor_payment_mail_status = 'not_sent', vendor_payment_mail_error = NULL, updated_at = NOW() WHERE id = {$invoiceId}");
                    }
                } else {
                    $errors[] = 'Invoice #' . $invoiceId . ': ' . (string) ($result['message'] ?? 'repair failed');
                }
            }
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage(), 'repaired' => $repaired);
        }
        return array(
            'success' => true,
            'message' => $repaired > 0 ? ('Repaired ' . $repaired . ' paid invoice(s).') : 'No paid invoices needed repair.',
            'repaired' => $repaired,
            'errors' => $errors,
        );
    }

    protected static function createMailer(array $transport)
    {
        if (defined('SYSTEMPATH') && class_exists(\Config\Services::class, false)) {
            return \Config\Services::email($transport, false);
        }

        if (!function_exists('lang')) {
            $stub = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Helpers' . DIRECTORY_SEPARATOR . 'lang_stub_helper.php';
            if (is_file($stub)) {
                require_once $stub;
            }
        }
        if (!class_exists(\CodeIgniter\Email\Email::class, false)) {
            $emailFile = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'system' . DIRECTORY_SEPARATOR . 'Email' . DIRECTORY_SEPARATOR . 'Email.php';
            if (is_file($emailFile)) {
                require_once $emailFile;
            }
        }
        return new \CodeIgniter\Email\Email($transport);
    }

    protected static function resolveMailTransportAndIdentity($brandId)
    {
        $brandId = (int) $brandId;
        $from = '';
        $fromName = 'Procurement';
        $host = '';
        $user = '';
        $pass = '';
        $port = 587;
        $crypto = 'tls';
        $source = 'none';

        try {
            $proc = \Config\Procurement_Native_Database::connect();
            $res = $proc->query("SELECT procurement_email_from, procurement_email_from_name, company_name,
                smtp_host, smtp_port, smtp_crypto, smtp_user, smtp_pass
                FROM proc_company_settings WHERE brand_id = {$brandId} LIMIT 1");
            if ($res && ($row = $res->fetch_assoc())) {
                $from = trim((string) ($row['procurement_email_from'] ?? ''));
                $fromName = trim((string) ($row['procurement_email_from_name'] ?? ($row['company_name'] ?? 'Procurement')));
                $host = trim((string) ($row['smtp_host'] ?? ''));
                $user = trim((string) ($row['smtp_user'] ?? ''));
                $pass = trim((string) ($row['smtp_pass'] ?? ''));
                $port = (int) ($row['smtp_port'] ?? 587);
                $crypto = strtolower(trim((string) ($row['smtp_crypto'] ?? 'tls')));
                if ($from !== '' && $host !== '') {
                    $source = 'proc_company_settings';
                }
            }
        } catch (\Throwable $e) {
        }

        if ($source === 'none') {
            try {
                $cfg = self::loadProcurementEmailConfig();
                $from = trim((string) ($cfg->fromEmail ?? ''));
                $fromName = trim((string) ($cfg->fromName ?? 'Procurement'));
                $host = trim((string) ($cfg->SMTPHost ?? ''));
                $user = trim((string) ($cfg->SMTPUser ?? ''));
                $pass = trim((string) ($cfg->SMTPPass ?? ''));
                $port = (int) ($cfg->SMTPPort ?? 587);
                $crypto = strtolower(trim((string) ($cfg->SMTPCrypto ?? 'tls')));
                $source = 'procurement_email_config';
            } catch (\Throwable $e) {
                return array(
                    'source' => 'error',
                    'from' => '',
                    'from_name' => $fromName,
                    'transport' => array(),
                    'error' => $e->getMessage(),
                );
            }
        }

        $transport = array(
            'protocol' => 'smtp',
            'SMTPHost' => $host,
            'SMTPUser' => $user,
            'SMTPPass' => $pass,
            'SMTPPort' => $port > 0 ? $port : 587,
            'SMTPTimeout' => 20,
            'SMTPKeepAlive' => false,
            'SMTPCrypto' => $crypto !== '' ? $crypto : 'tls',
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

        return array(
            'source' => $source,
            'from' => $from,
            'from_name' => $fromName,
            'transport' => $transport,
        );
    }

    protected static function loadProcurementEmailConfig()
    {
        if (function_exists('config')) {
            $cfg = config('ProcurementEmail');
            if (is_object($cfg) && trim((string) ($cfg->fromEmail ?? '')) !== '') {
                return $cfg;
            }
        }
        if (class_exists(\Config\ProcurementEmail::class, false)) {
            return new \Config\ProcurementEmail();
        }
        self::ensureBaseConfigLoaded();
        $paths = array();
        if (defined('APPPATH')) {
            $paths[] = rtrim(APPPATH, '\\/') . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'ProcurementEmail.php';
        }
        if (defined('FCPATH')) {
            $paths[] = rtrim(FCPATH, '\\/') . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'ProcurementEmail.php';
        }
        $paths[] = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'ProcurementEmail.php';
        foreach ($paths as $file) {
            if (!is_file($file)) {
                continue;
            }
            require_once $file;
            if (class_exists(\Config\ProcurementEmail::class, false)) {
                return new \Config\ProcurementEmail();
            }
        }
        throw new \RuntimeException('Class "Config\\ProcurementEmail" not found');
    }

    protected static function ensureBaseConfigLoaded()
    {
        if (class_exists(\CodeIgniter\Config\BaseConfig::class, false)) {
            return;
        }
        $paths = array();
        if (defined('SYSTEMPATH')) {
            $paths[] = rtrim(SYSTEMPATH, '\\/') . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'BaseConfig.php';
        }
        $paths[] = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'system' . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'BaseConfig.php';
        foreach ($paths as $file) {
            if (is_file($file)) {
                require_once $file;
                return;
            }
        }
    }

    public static function isAutoSendEnabled($brandId, array $invoice = array())
    {
        if (!empty($invoice['auto_send_payment_advice'])) {
            return true;
        }
        try {
            $proc = \Config\Procurement_Native_Database::connect();
            $brandId = (int) $brandId;
            $res = $proc->query("SELECT auto_send_payment_advice FROM proc_company_settings WHERE brand_id = {$brandId} LIMIT 1");
            if ($res && ($row = $res->fetch_assoc()) && !empty($row['auto_send_payment_advice'])) {
                return true;
            }
        } catch (\Throwable $e) {
        }
        return false;
    }

    public static function fetchMailLogs($invoiceId)
    {
        $invoiceId = (int) $invoiceId;
        $rows = array();
        try {
            $proc = \Config\Procurement_Native_Database::connect();
            $res = $proc->query("SELECT * FROM proc_vendor_payment_advice_mail_logs WHERE invoice_id = {$invoiceId} ORDER BY id DESC LIMIT 50");
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $rows[] = $row;
                }
            }
        } catch (\Throwable $e) {
        }
        return $rows;
    }

    protected static function fetchInvoice($invoiceId, $brandId)
    {
        try {
            $proc = \Config\Procurement_Native_Database::connect();
            $sql = "SELECT vi.*, po.po_no, v.vendor_name, v.email, v.primary_contact_email
                FROM proc_pm_vendor_invoices vi
                LEFT JOIN proc_pm_purchase_orders po ON po.id = vi.po_id
                LEFT JOIN proc_vendors v ON v.id = vi.vendor_id
                WHERE vi.id = " . (int) $invoiceId;
            if ((int) $brandId > 0) {
                $sql .= ' AND vi.brand_id = ' . (int) $brandId;
            }
            $sql .= ' LIMIT 1';
            $res = $proc->query($sql);
            return ($res && ($row = $res->fetch_assoc()))
                ? \App\Services\procurement\ProcurementVendorContactService::applyResolvedEmail($row)
                : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected static function safeAttachments(array $invoice)
    {
        $out = array();
        $path = trim((string) ($invoice['payment_advice_path'] ?? ''));
        if ($path !== '') {
            $disk = self::diskPathFromRelative($path);
            if (is_file($disk)) {
                $out[] = array(
                    'type' => 'payment_advice',
                    'file_name' => basename($disk),
                    'disk_path' => $disk,
                    'url' => (string) ($invoice['payment_advice_url'] ?? ''),
                );
            }
        }
        return $out;
    }

    protected static function syncMirPaymentAdviceStatus($invoiceId, array $invoice)
    {
        try {
            $erp = \Config\ERP_Database::connect();
            $mir = $erp->query("SELECT id, response_json FROM erp_module_integration_requests
                WHERE source_module='procurement' AND target_module='finance'
                  AND reference_type='proc_pm_vendor_invoice' AND reference_id=" . (int) $invoiceId . "
                ORDER BY id DESC LIMIT 1");
            if (!$mir || !($row = $mir->fetch_assoc())) {
                return;
            }
            $existing = json_decode((string) ($row['response_json'] ?? ''), true);
            if (!is_array($existing)) {
                $existing = array();
            }
            $existing['payment_status'] = 'paid';
            $existing['finance_payment_status'] = 'paid';
            $existing['payment_reference_no'] = (string) ($invoice['payment_reference_no'] ?? '');
            $existing['payment_advice_status'] = (string) ($invoice['payment_advice_status'] ?? 'ready_to_send');
            $existing['vendor_payment_mail_status'] = (string) ($invoice['vendor_payment_mail_status'] ?? 'not_sent');
            $erp->query("UPDATE erp_module_integration_requests SET request_status='completed',
                response_json='" . $erp->real_escape_string(json_encode($existing)) . "',
                processed_at=NOW() WHERE id=" . (int) $row['id']);
        } catch (\Throwable $e) {
        }
    }

    protected static function updateInvoiceMailStatus($invoiceId, $status, $error, $userId)
    {
        try {
            $proc = \Config\Procurement_Native_Database::connect();
            $now = date('Y-m-d H:i:s');
            $sets = array(
                "vendor_payment_mail_status = '" . $proc->real_escape_string($status) . "'",
                "updated_at = '{$now}'",
            );
            if (in_array($status, array('sent', 'resent'), true)) {
                $sets[] = "vendor_payment_mail_sent_at = '{$now}'";
                $sets[] = "payment_advice_status = 'sent'";
                if ($userId > 0) {
                    $sets[] = 'vendor_payment_mail_sent_by = ' . (int) $userId;
                }
            }
            if ($error !== '') {
                $sets[] = "vendor_payment_mail_error = '" . $proc->real_escape_string(substr($error, 0, 1000)) . "'";
            }
            $proc->query('UPDATE proc_pm_vendor_invoices SET ' . implode(', ', $sets) . ' WHERE id = ' . (int) $invoiceId);
        } catch (\Throwable $e) {
        }
    }

    protected static function updateAdviceStatus($invoiceId, $status)
    {
        try {
            $proc = \Config\Procurement_Native_Database::connect();
            $proc->query("UPDATE proc_pm_vendor_invoices SET payment_advice_status = '" . $proc->real_escape_string($status) . "', updated_at = NOW() WHERE id = " . (int) $invoiceId);
        } catch (\Throwable $e) {
        }
    }

    protected static function logMail(array $invoice, array $data)
    {
        try {
            $proc = \Config\Procurement_Native_Database::connect();
            $now = date('Y-m-d H:i:s');
            $proc->query("INSERT INTO proc_vendor_payment_advice_mail_logs
                (brand_id, invoice_id, po_id, vendor_id, to_email, cc_email, subject, body_html, attachment_paths_json,
                 mail_status, send_mode, sent_by, sent_at, created_at, updated_at, error_message)
                VALUES (
                " . (int) ($invoice['brand_id'] ?? 1) . ",
                " . (int) $invoice['id'] . ",
                " . (int) ($invoice['po_id'] ?? 0) . ",
                " . (int) ($invoice['vendor_id'] ?? 0) . ",
                '" . $proc->real_escape_string((string) ($data['to_email'] ?? '')) . "',
                '',
                '" . $proc->real_escape_string((string) ($data['subject'] ?? '')) . "',
                '" . $proc->real_escape_string((string) ($data['body_html'] ?? '')) . "',
                '" . $proc->real_escape_string(json_encode($data['attachments'] ?? array())) . "',
                '" . $proc->real_escape_string((string) ($data['mail_status'] ?? 'queued')) . "',
                '" . $proc->real_escape_string((string) ($data['send_mode'] ?? 'manual')) . "',
                " . ((int) ($data['sent_by'] ?? 0) ?: 'NULL') . ",
                " . (in_array(($data['mail_status'] ?? ''), array('sent', 'resent'), true) ? "'{$now}'" : 'NULL') . ",
                '{$now}', '{$now}',
                " . (!empty($data['error_message']) ? "'" . $proc->real_escape_string(substr((string) $data['error_message'], 0, 1000)) . "'" : 'NULL') . "
                )");
            return (int) $proc->insert_id;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    protected static function adviceStorageDir()
    {
        return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'procurement' . DIRECTORY_SEPARATOR . 'payment_advice';
    }

    protected static function diskPathFromRelative($relative)
    {
        $relative = ltrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $relative), DIRECTORY_SEPARATOR);
        return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . $relative;
    }

    protected static function publicUrlForRelative($relative)
    {
        try {
            return base_url($relative);
        } catch (\Throwable $e) {
            return '/' . ltrim($relative, '/');
        }
    }

    protected static function emailConfig($cfg)
    {
        $config = array(
            'protocol' => $cfg->protocol ?? 'smtp',
            'SMTPHost' => $cfg->SMTPHost ?? '',
            'SMTPUser' => $cfg->SMTPUser ?? '',
            'SMTPPass' => $cfg->SMTPPass ?? '',
            'SMTPPort' => (int) ($cfg->SMTPPort ?? 587),
            'SMTPTimeout' => (int) ($cfg->SMTPTimeout ?? 20),
            'SMTPKeepAlive' => $cfg->SMTPKeepAlive ?? false,
            'SMTPCrypto' => $cfg->SMTPCrypto ?? 'tls',
            'mailType' => $cfg->mailType ?? 'html',
            'charset' => $cfg->charset ?? 'UTF-8',
            'wordWrap' => $cfg->wordWrap ?? true,
            'wrapChars' => $cfg->wrapChars ?? 76,
            'validate' => $cfg->validate ?? false,
            'priority' => $cfg->priority ?? 3,
            'CRLF' => $cfg->CRLF ?? "\r\n",
            'newline' => $cfg->newline ?? "\r\n",
        );
        if (isset($cfg->SMTPOptions) && is_array($cfg->SMTPOptions)) {
            $config['SMTPOptions'] = $cfg->SMTPOptions;
        }
        return $config;
    }

    // #region agent log
    protected static function debugLog($hypothesisId, $location, $message, array $data = array())
    {
        $payload = array(
            'sessionId' => '784a57',
            'hypothesisId' => (string) $hypothesisId,
            'location' => (string) $location,
            'message' => (string) $message,
            'data' => $data,
            'timestamp' => (int) round(microtime(true) * 1000),
        );
        $logDir = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $line = json_encode($payload) . PHP_EOL;
        $root = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR;
        @file_put_contents($root . 'debug-784a57.log', $line, FILE_APPEND);
        @file_put_contents($logDir . DIRECTORY_SEPARATOR . 'debug-784a57.log', $line, FILE_APPEND);
    }
    // #endregion

    protected static function paymentAdviceEmailHtml(array $invoice)
    {
        $theme = ProcurementPoThemeDocumentHtml::class;
        $vendor = (string) ($invoice['vendor_name'] ?? 'Vendor');
        $invoiceNo = (string) ($invoice['invoice_no'] ?? '');
        $poNo = (string) ($invoice['po_no'] ?? '');
        $amount = (float) ($invoice['paid_amount'] ?? ($invoice['total_amount'] ?? 0));
        $date = substr((string) ($invoice['finance_paid_at'] ?? date('Y-m-d')), 0, 10);
        $ref = (string) ($invoice['payment_reference_no'] ?? ($invoice['finance_payment_ref'] ?? ''));
        $company = 'Procurement';
        try {
            $settings = new \App\Models\Procurement\ProcurementSettingsModel();
            $cfg = $settings->settings((int) ($invoice['brand_id'] ?? 0));
            $company = trim((string) ($cfg['company_name'] ?? 'Procurement'));
            if ($company === '') {
                $company = 'Procurement';
            }
        } catch (\Throwable $e) {
        }

        $receiptUrl = '';
        if (!empty($invoice['id'])) {
            $receiptUrl = site_url('procurement/invoices/document/' . (int) $invoice['id']);
        }

        return $theme::emailPage(array(
            'company' => $company,
            'title' => 'Payment Advice',
            'subtitle' => 'Invoice ' . $invoiceNo . ($poNo !== '' ? ' · PO ' . $poNo : ''),
            'amount_label' => 'Amount Paid',
            'amount' => $amount,
            'intro_html' => '<p style="margin:0 0 18px;font-size:14px;line-height:1.65;color:#475569;">Dear '
                . $theme::esc($vendor) . ', we have processed payment for your invoice '
                . '<strong style="color:#111827;">' . $theme::esc($invoiceNo) . '</strong>'
                . ($poNo !== '' ? ' against purchase order <strong style="color:#111827;">' . $theme::esc($poNo) . '</strong>' : '')
                . '. A printable PO-format payment advice is attached for your records.</p>',
            'party_left_label' => 'Vendor',
            'party_left_name' => $vendor,
            'party_right_label' => 'Linked Purchase Order',
            'party_right_name' => $poNo !== '' ? $poNo : '—',
            'party_right_sub' => 'Invoice ' . $invoiceNo,
            'meta' => array(
                'Payment date' => $date,
                'Payment mode' => 'Bank Transfer',
                'UTR / Ref' => $ref !== '' ? $ref : '—',
                'Invoice total' => $theme::money($invoice['total_amount'] ?? $amount),
            ),
            'cta_url' => $receiptUrl,
            'cta_heading' => 'Printable Invoice',
            'cta_label' => 'Open invoice & print PDF',
            'cta_hint' => 'Same layout as your purchase order document — use Print / Save PDF from the toolbar.',
            'footer_note_html' => 'This is a payment advice tagged to PO ' . $theme::esc($poNo !== '' ? $poNo : '—') . ' — not a tax invoice.',
            'footer' => $company . ' · Procurement · Payment advice for ' . $invoiceNo,
        ));
    }

    protected static function paymentAdviceDocumentHtml(array $invoice, array $bankHint, $adviceNo)
    {
        $theme = ProcurementPoThemeDocumentHtml::class;
        $invoice['payment_reference_no'] = $invoice['payment_reference_no'] ?? ($bankHint['bank_reference_no'] ?? ($bankHint['utr_no'] ?? ''));
        $invoice['paid_amount'] = $invoice['paid_amount'] ?? ($bankHint['amount'] ?? ($invoice['total_amount'] ?? 0));
        $invoice['finance_paid_at'] = $invoice['finance_paid_at'] ?? ($bankHint['paid_at'] ?? date('Y-m-d H:i:s'));

        $invoiceNo = (string) ($invoice['invoice_no'] ?? '');
        $poNo = (string) ($invoice['po_no'] ?? '');
        $vendor = (string) ($invoice['vendor_name'] ?? 'Vendor');
        $amount = (float) ($invoice['paid_amount'] ?? 0);
        $date = substr((string) ($invoice['finance_paid_at'] ?? date('Y-m-d')), 0, 10);
        $ref = (string) ($invoice['payment_reference_no'] ?? '');
        $company = 'Procurement';
        try {
            $settings = new \App\Models\Procurement\ProcurementSettingsModel();
            $cfg = $settings->settings((int) ($invoice['brand_id'] ?? 0));
            $company = trim((string) ($cfg['company_name'] ?? 'Procurement'));
            if ($company === '') {
                $company = 'Procurement';
            }
        } catch (\Throwable $e) {
        }

        return $theme::printablePage(array(
            'toolbar_title' => $company . ' · Payment Advice',
            'page_title' => 'Payment Advice ' . $adviceNo,
            'doc_kind' => 'Payment Advice',
            'doc_no' => (string) $adviceNo,
            'subtitle' => 'Tagged to invoice ' . $invoiceNo . ($poNo !== '' ? ' · PO ' . $poNo : ''),
            'grand_label' => 'Amount Paid',
            'grand_amount' => $amount,
            'party_left_label' => 'Vendor',
            'party_left_name' => $vendor,
            'party_left_lines' => array(
                'Email: ' . $theme::display($invoice['email'] ?? '', '—'),
            ),
            'party_right_label' => 'Buyer',
            'party_right_name' => $company,
            'party_right_lines' => array(
                'Document: Payment advice (not a tax invoice)',
                'Linked PO: ' . $theme::display($poNo, '—'),
            ),
            'facts' => array(
                'Invoice No' => $invoiceNo,
                'Purchase Order' => $poNo !== '' ? $poNo : '—',
                'Payment Date' => $date,
                'UTR / Reference' => $ref !== '' ? $ref : '—',
                'Payment Mode' => 'Bank Transfer',
                'Invoice Total' => $theme::money($invoice['total_amount'] ?? $amount),
                'Advice No' => (string) $adviceNo,
                'Status' => 'Paid',
            ),
            'table_headers' => array('#', 'Description', 'Reference', array('label' => 'Amount', 'num' => true)),
            'table_rows' => array(
                array(
                    '1',
                    array('html' => '<strong>Payment against invoice ' . $theme::esc($invoiceNo) . '</strong>'),
                    $theme::display($ref, '—'),
                    array('num' => true, 'html' => '<strong>' . $theme::esc($theme::money($amount)) . '</strong>'),
                ),
            ),
            'totals' => array(
                'Invoice Total' => (float) ($invoice['total_amount'] ?? $amount),
                'Amount Paid' => $amount,
            ),
            'terms' => array(
                'Document type' => 'Payment advice (not a tax invoice)',
                'Linked PO' => $poNo !== '' ? $poNo : '—',
                'Status' => 'Paid',
            ),
        ));
    }

    protected static function friendlyEmailError($debug)
    {
        $debug = trim((string) $debug);
        return $debug !== '' ? substr($debug, 0, 700) : 'Email service returned false.';
    }
}
