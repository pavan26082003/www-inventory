<?php

namespace App\Services\APIGuide;

/**
 * API Guide employee invitation mail.
 *
 * Uses the same SMTP mailbox flow as FinanceInvitationMailService
 * (invitation_mailbox, then procurement company SMTP).
 * The mailbox secret is read from the encrypted application setting
 * ag_employee_invite_smtp_pass. This service does not call send_app_mail().
 *
 * Certificate checks are disabled only inside this mailer so local Gmail
 * delivery matches the working Finance invitation mailer. That is not the
 * application-wide production TLS default.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideEmployeeInvitationMailService
{
    public function send(array $message)
    {
        $to = strtolower(trim((string) ($message['to'] ?? '')));
        $subject = trim((string) ($message['subject'] ?? "You're invited to E-Factor API Guide"));
        $html = (string) ($message['html'] ?? '');
        $text = trim((string) ($message['text'] ?? ''));

        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || $html === '') {
            return $this->failure($to, 'The invitation email could not be sent.');
        }

        if (!$this->loadMailer()) {
            return $this->failure($to, 'Mailer library is missing.');
        }

        $candidates = $this->smtpCandidates();
        if (empty($candidates)) {
            return $this->failure($to, 'Invitation mailbox is not configured.');
        }

        $last = 'The invitation email could not be sent.';
        foreach ($candidates as $smtp) {
            $sent = $this->sendWithPhpMailer($smtp, $to, $subject, $html, $text);
            if (!empty($sent['success'])) {
                return $sent;
            }
            $last = (string) ($sent['message'] ?? $last);
        }

        return $this->failure($to, $this->safeReason($last));
    }

    protected function loadMailer()
    {
        if (class_exists('\PHPMailer\PHPMailer\PHPMailer')) {
            return true;
        }

        $roots = array();
        if (defined('ROOTPATH')) {
            $roots[] = ROOTPATH;
        }
        if (defined('FCPATH')) {
            $roots[] = FCPATH;
        }
        foreach ($roots as $root) {
            $vendor = rtrim($root, '\\/') . DIRECTORY_SEPARATOR . 'v8' . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
            if (is_file($vendor)) {
                require_once $vendor;
                break;
            }
        }

        return class_exists('\PHPMailer\PHPMailer\PHPMailer');
    }

    protected function smtpCandidates()
    {
        $candidates = array();
        $this->pushCandidate($candidates, array(
            'host' => $this->setting('ag_employee_invite_smtp_host', 'smtp.gmail.com'),
            'user' => $this->setting('ag_employee_invite_smtp_user', ''),
            'pass' => $this->secret(),
            'port' => (int) $this->setting('ag_employee_invite_smtp_port', '587'),
            'secure' => $this->setting('ag_employee_invite_smtp_crypto', 'tls'),
            'from_name' => 'E-Factor API Guide',
            'source' => 'invitation_mailbox',
        ));
        $this->appendProcurementCandidates($candidates);

        return array_values($candidates);
    }

    protected function appendProcurementCandidates(array &$candidates)
    {
        if (!class_exists('\Config\Procurement_Native_Database')) {
            return;
        }

        try {
            $db = \Config\Procurement_Native_Database::connect();
            $sql = "SELECT smtp_host, smtp_user, smtp_pass, smtp_port, smtp_crypto
                    FROM proc_company_settings
                    WHERE COALESCE(smtp_user, '') <> ''
                      AND COALESCE(smtp_pass, '') <> ''
                    ORDER BY brand_id ASC
                    LIMIT 3";
            $result = @$db->query($sql);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $this->pushCandidate($candidates, array(
                        'host' => (string) ($row['smtp_host'] ?? ''),
                        'user' => (string) ($row['smtp_user'] ?? ''),
                        'pass' => (string) ($row['smtp_pass'] ?? ''),
                        'port' => (int) ($row['smtp_port'] ?? 587),
                        'secure' => (string) ($row['smtp_crypto'] ?? 'tls'),
                        'from_name' => 'E-Factor API Guide',
                        'source' => 'procurement_settings',
                    ));
                }
            }
        } catch (\Throwable $e) {
        }
    }

    protected function pushCandidate(array &$candidates, array $smtp)
    {
        $host = trim((string) ($smtp['host'] ?? ''));
        $user = trim((string) ($smtp['user'] ?? ''));
        $pass = preg_replace('/\s+/', '', (string) ($smtp['pass'] ?? ''));
        $secure = strtolower(trim((string) ($smtp['secure'] ?? 'tls')));
        $port = (int) ($smtp['port'] ?? 587);
        if ($host === '') {
            $host = 'smtp.gmail.com';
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
            'from_name' => 'E-Factor API Guide',
            'source' => (string) ($smtp['source'] ?? 'smtp'),
        );
    }

    protected function sendWithPhpMailer(array $smtp, $to, $subject, $html, $text)
    {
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
            $mail->setFrom($smtp['user'], 'E-Factor API Guide');
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = $text !== '' ? $text : trim(strip_tags($html));
            $mail->send();
        } catch (\Throwable $e) {
            return $this->failure($to, $this->safeReason($e->getMessage()), $smtp);
        }

        return array(
            'success' => true,
            'sent' => true,
            'message' => 'Invitation sent successfully.',
            'to' => $to,
            'source' => (string) $smtp['source'],
            'host' => (string) $smtp['host'],
            'port' => (int) $smtp['port'],
            'secure' => (string) $smtp['secure'],
            'user' => (string) $smtp['user'],
        );
    }

    protected function setting($name, $default)
    {
        if (function_exists('get_setting')) {
            $value = get_setting($name);
            $value = is_string($value) ? trim($value) : '';
            if ($value !== '') {
                return $value;
            }
        }

        try {
            $model = new \App\Models\Settings_model();
            $value = $model->get_setting($name);
            $value = is_string($value) ? trim($value) : '';
            if ($value !== '') {
                return $value;
            }
        } catch (\Throwable $e) {
        }

        return $default;
    }

    protected function secret()
    {
        if (!function_exists('decode_password')) {
            return '';
        }

        return (string) decode_password($this->setting('ag_employee_invite_smtp_pass', ''), 'ag_employee_invite_smtp_pass');
    }

    protected function failure($to, $message, array $smtp = array())
    {
        $result = array(
            'success' => false,
            'sent' => false,
            'message' => $message !== '' ? $message : 'The invitation email could not be sent.',
            'to' => (string) $to,
        );
        if (!empty($smtp['source'])) {
            $result['source'] = (string) $smtp['source'];
            $result['host'] = (string) ($smtp['host'] ?? '');
            $result['port'] = (int) ($smtp['port'] ?? 0);
            $result['secure'] = (string) ($smtp['secure'] ?? '');
            $result['user'] = (string) ($smtp['user'] ?? '');
        }

        return $result;
    }

    protected function safeReason($debug)
    {
        $text = strtolower(trim(strip_tags((string) $debug)));
        if ($text === '') {
            return 'The invitation email could not be sent.';
        }
        if (strpos($text, 'authenticat') !== false || strpos($text, 'username and password') !== false || strpos($text, 'password') !== false) {
            return 'authentication rejected';
        }
        if (strpos($text, 'connect') !== false || strpos($text, 'timed out') !== false || strpos($text, 'could not connect') !== false) {
            return 'connection failed';
        }
        if (strpos($text, 'recipient') !== false || strpos($text, 'mailbox unavailable') !== false) {
            return 'recipient rejected';
        }
        if (strpos($text, 'sender') !== false || strpos($text, 'from address') !== false || strpos($text, 'relay') !== false) {
            return 'sender rejected';
        }

        return 'The invitation email could not be sent.';
    }
}
