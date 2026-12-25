<?php

namespace App\Services\APIGuide;

/**
 * Sends Employee Directory invitation emails using the same Gmail mailbox
 * as Procurement vendor RFQ/PO emails. PHP 7.4.33 compatible.
 */
class APIGuideInvitationMailService
{
    public function send($brandId, $to, $subject, $html, $text = '')
    {
        $to = strtolower(trim((string) $to));
        $subject = trim((string) $subject);
        $html = (string) $html;
        $text = (string) $text;
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'A valid employee email is required.');
        }
        if ($subject === '' || $html === '') {
            return array('success' => false, 'message' => 'Invitation email content is missing.');
        }

        $candidates = $this->smtpCandidates(trim((string) $brandId));
        if (empty($candidates)) {
            return array('success' => false, 'message' => 'Invitation mailbox is not configured.');
        }

        $vendor = FCPATH . 'v8' . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
        if (!is_file($vendor)) {
            return array('success' => false, 'message' => 'Mailer library is missing.');
        }
        require_once $vendor;

        $lastError = 'SMTP send failed.';
        foreach ($candidates as $smtp) {
            $sent = $this->sendWithPhpMailer($smtp, $to, $subject, $html, $text);
            if (!empty($sent['success'])) {
                return $sent;
            }
            $lastError = (string) ($sent['message'] ?? $lastError);
        }

        $friendly = $this->friendlyError($lastError);
        return array(
            'success' => false,
            'message' => $friendly,
            'to' => $to,
        );
    }

    private function smtpCandidates($brandId)
    {
        $candidates = array();
        $this->pushCandidate($candidates, array(
            'host' => 'smtp.gmail.com',
            'user' => 'sudhaefactorioe@gmail.com',
            'pass' => 'oxsyywryktbcmkgk',
            'port' => 587,
            'secure' => 'tls',
            'from_name' => 'eFactor Team',
            'source' => 'invitation_mailbox',
        ));

        try {
            $db = \Config\Procurement_Native_Database::connect();
            $brandKey = trim((string) $brandId);
            $brandSql = ctype_digit($brandKey)
                ? ((int) $brandKey)
                : ("'" . addslashes($brandKey) . "'");
            $sql = 'SELECT smtp_host, smtp_user, smtp_pass, smtp_port, smtp_crypto, procurement_email_from_name
                    FROM proc_company_settings
                    WHERE COALESCE(smtp_user, \'\') <> \'\'
                      AND COALESCE(smtp_pass, \'\') <> \'\'
                    ORDER BY CASE WHEN CAST(brand_id AS CHAR) = ' . $brandSql . ' THEN 0 ELSE 1 END, brand_id ASC
                    LIMIT 3';
            $result = @$db->query($sql);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $this->pushCandidate($candidates, array(
                        'host' => (string) ($row['smtp_host'] ?? ''),
                        'user' => (string) ($row['smtp_user'] ?? ''),
                        'pass' => (string) ($row['smtp_pass'] ?? ''),
                        'port' => (int) ($row['smtp_port'] ?? 587),
                        'secure' => (string) ($row['smtp_crypto'] ?? 'tls'),
                        'from_name' => (string) ($row['procurement_email_from_name'] ?? 'eFactor Team'),
                        'source' => 'procurement_settings',
                    ));
                }
            }
        } catch (\Throwable $e) {
        }

        return array_values($candidates);
    }

    private function pushCandidate(array &$candidates, array $smtp)
    {
        $host = trim((string) ($smtp['host'] ?? ''));
        $user = trim((string) ($smtp['user'] ?? ''));
        $pass = preg_replace('/\s+/', '', (string) ($smtp['pass'] ?? ''));
        $fromName = trim((string) ($smtp['from_name'] ?? 'eFactor Team'));
        $secure = strtolower(trim((string) ($smtp['secure'] ?? 'tls')));
        $port = (int) ($smtp['port'] ?? 587);
        if ($host === '') {
            $host = 'smtp.gmail.com';
        }
        if ($fromName === '') {
            $fromName = 'eFactor Team';
        }
        if ($secure === '' || $secure === 'none') {
            $secure = ($port === 465) ? 'ssl' : 'tls';
        }
        if ($port <= 0) {
            $port = ($secure === 'ssl') ? 465 : 587;
        }
        if ($user === '' || $pass === '') {
            return;
        }
        $key = strtolower($user) . '|' . sha1($pass);
        if (isset($candidates[$key])) {
            return;
        }
        $candidates[$key] = array(
            'host' => $host,
            'user' => $user,
            'pass' => $pass,
            'port' => $port,
            'secure' => $secure,
            'from_name' => $fromName,
            'source' => (string) ($smtp['source'] ?? 'smtp'),
        );
    }

    private function sendWithPhpMailer(array $smtp, $to, $subject, $html, $text)
    {
        $lastError = 'SMTP send failed.';
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $smtp['host'];
            $mail->SMTPAuth = true;
            $mail->AuthType = 'LOGIN';
            $mail->Username = $smtp['user'];
            $mail->Password = $smtp['pass'];
            $mail->SMTPSecure = (string) $smtp['secure'];
            $mail->Port = (int) $smtp['port'];
            $mail->Timeout = 20;
            $mail->CharSet = 'UTF-8';
            $mail->SMTPKeepAlive = false;
            $mail->SMTPAutoTLS = true;
            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ),
            );
            $mail->setFrom($smtp['user'], $smtp['from_name']);
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = $text !== '' ? $text : strip_tags($html);
            $mail->send();
            return array(
                'success' => true,
                'message' => 'Invitation sent to ' . $to . '. Check inbox and spam.',
                'to' => $to,
                'source' => (string) $smtp['source'],
            );
        } catch (\Throwable $e) {
            $lastError = $e->getMessage();
        }

        return array(
            'success' => false,
            'message' => $lastError,
            'to' => $to,
        );
    }

    private function friendlyError($debug)
    {
        $text = strtolower(trim(strip_tags((string) $debug)));
        if (strpos($text, 'authenticate') !== false || strpos($text, 'username and password') !== false) {
            return 'Invitation email could not be delivered: Gmail rejected the mailbox login. Check the invitation Gmail App Password, then click Invite / Resend again.';
        }
        if ($text === '') {
            return 'Invitation email could not be delivered.';
        }
        return 'Invitation email could not be delivered: ' . trim(strip_tags((string) $debug));
    }
}
