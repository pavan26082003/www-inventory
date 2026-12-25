<?php

namespace App\Services\HRMS\Employees;

/**
 * Employee onboarding invitation mail.
 *
 * Uses the existing Config\HRMSRecruitmentEmail SMTP transport so Employee
 * Master does not create or duplicate mail credentials.
 *
 * The invitation does NOT create an HRMS employee record. HR must verify the
 * registered eFactor identity before EmployeeProfileService creates the real
 * employee.
 *
 * PHP target: 7.4.33
 * CodeIgniter target: 4.1.1
 */
class EmployeeInvitationMailService
{
    /** @var string */
    private $apkUrl = 'https://play.google.com/store/apps/details?id=tech.efactor.ioe&hl=en_IN';

    public function send(string $to, string $displayName = ''): array
    {
        $to = strtolower(trim($to));
        $displayName = trim($displayName);

        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return array(
                'success' => false,
                'message' => 'Enter a valid employee email address before sending the invitation.',
            );
        }

        if ($displayName === '') {
            $displayName = $to;
        }

        if (!class_exists('\\Config\\HRMSRecruitmentEmail')) {
            return array(
                'success' => false,
                'message' => 'HRMS email configuration is not available.',
            );
        }

        $cfg = new \Config\HRMSRecruitmentEmail();
        $fromEmail = trim((string) ($cfg->fromEmail ?? ''));
        $fromName = trim((string) ($cfg->fromName ?? 'Efactor HR Team'));
        $replyEmail = trim((string) ($cfg->replyToEmail ?? $fromEmail));
        $replyName = trim((string) ($cfg->replyToName ?? $fromName));
        $smtpUser = trim((string) ($cfg->SMTPUser ?? ''));
        $smtpPass = trim((string) ($cfg->SMTPPass ?? ''));

        if ($fromEmail === '' || $smtpUser === '' || $smtpPass === '') {
            return array(
                'success' => false,
                'message' => 'HRMS invitation email is not configured.',
            );
        }

        $subject = "You're invited to join eFactor";
        $html = $this->htmlBody($displayName, $to);
        $plain = $this->plainBody($displayName, $to);

        $keys = array(
            'protocol',
            'SMTPHost',
            'SMTPUser',
            'SMTPPass',
            'SMTPPort',
            'SMTPTimeout',
            'SMTPKeepAlive',
            'SMTPCrypto',
            'mailType',
            'charset',
            'wordWrap',
            'wrapChars',
            'validate',
            'priority',
            'CRLF',
            'newline',
            'BCCBatchMode',
            'BCCBatchSize',
            'SMTPOptions',
        );

        $transport = array();
        foreach ($keys as $key) {
            if (isset($cfg->{$key})) {
                $transport[$key] = $cfg->{$key};
            }
        }

        try {
            $email = \Config\Services::email(null, false);
            $email->initialize($transport);
            $email->clear(true);

            if (method_exists($email, 'setNewline')) {
                $email->setNewline("\r\n");
            }
            if (method_exists($email, 'setCRLF')) {
                $email->setCRLF("\r\n");
            }

            $email->setFrom($fromEmail, $fromName !== '' ? $fromName : 'Efactor HR Team');
            $email->setReplyTo(
                $replyEmail !== '' ? $replyEmail : $fromEmail,
                $replyName !== '' ? $replyName : $fromName
            );
            $email->setTo($to);
            $email->setSubject($subject);
            $email->setMailType('html');
            $email->setMessage($html);

            if (method_exists($email, 'setAltMessage')) {
                $email->setAltMessage($plain);
            }

            $sent = (bool) $email->send(false);
            $email->clear(true);

            if (!$sent) {
                return array(
                    'success' => false,
                    'message' => 'Invitation email could not be delivered. Check the HRMS mail configuration and try again.',
                );
            }

            return array(
                'success' => true,
                'message' => 'Invitation sent to ' . $to . '. Ask the employee to register or log in using the same email and mobile number.',
                'to' => $to,
                'apk_url' => $this->apkUrl,
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee invitation email failed: ' . $e->getMessage());

            return array(
                'success' => false,
                'message' => 'Invitation email could not be delivered. Please try again.',
            );
        }
    }

    private function htmlBody(string $displayName, string $email): string
    {
        $name = htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8');
        $to = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
        $apk = htmlspecialchars($this->apkUrl, ENT_QUOTES, 'UTF-8');

        return '<div style="background:#f4f6f8;padding:36px 16px;font-family:Arial,sans-serif;color:#172033;">'
            . '<div style="max-width:620px;margin:0 auto;background:#ffffff;border:1px solid #dfe4ea;border-radius:8px;overflow:hidden;">'
            . '<div style="padding:24px 26px;background:#1f2937;color:#ffffff;">'
            . '<div style="font-size:22px;font-weight:600;">You are invited to eFactor</div>'
            . '<div style="margin-top:6px;font-size:13px;opacity:.82;">Employee onboarding invitation</div>'
            . '</div>'
            . '<div style="padding:26px;">'
            . '<p style="margin:0 0 14px;font-size:15px;">Hello ' . $name . ',</p>'
            . '<p style="margin:0 0 14px;font-size:14px;line-height:1.65;">Your organization has invited you to complete your eFactor account setup for employee onboarding.</p>'
            . '<p style="margin:0 0 14px;font-size:14px;line-height:1.65;">Download the eFactor app and register or sign in using this email address and your mobile number:</p>'
            . '<p style="margin:0 0 20px;font-size:15px;"><strong>' . $to . '</strong></p>'
            . '<p style="text-align:center;margin:22px 0;">'
            . '<a href="' . $apk . '" style="display:inline-block;background:#1f2937;color:#ffffff;text-decoration:none;padding:11px 18px;border-radius:6px;font-size:14px;font-weight:600;">Get the eFactor App on Google Play</a>'
            . '</p>'
            . '<p style="margin:0 0 12px;font-size:12px;line-height:1.6;color:#667085;">If the button does not work, open this link:<br><span style="word-break:break-all;">' . $apk . '</span></p>'
            . '<p style="margin:18px 0 0;font-size:14px;line-height:1.65;">After registration or login, HR will verify the same eFactor identity and complete your employee record. You do not need to send a Factor ID manually unless HR specifically asks for it.</p>'
            . '<p style="margin:22px 0 0;font-size:14px;">Regards,<br>Efactor HR Team</p>'
            . '</div></div></div>';
    }

    private function plainBody(string $displayName, string $email): string
    {
        return "Hello {$displayName},\n\n"
            . "Your organization has invited you to complete your eFactor account setup for employee onboarding.\n\n"
            . "Download the eFactor app and register or sign in using this email address and your mobile number:\n"
            . "{$email}\n\n"
            . "Download eFactor App:\n{$this->apkUrl}\n\n"
            . "After registration or login, HR will verify the same eFactor identity and complete your employee record.\n"
            . "You do not need to send a Factor ID manually unless HR specifically asks for it.\n\n"
            . "Regards,\nEfactor HR Team";
    }
}
