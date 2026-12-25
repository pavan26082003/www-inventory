<?php

namespace App\Services\CustomerSupport;

/**
 * Registration invitation mail for Customer Support.
 * A saved invitation, a send attempt, and an accepted send are separate states.
 * PHP 7.4.33 compatible.
 */
class InvitationMailService
{
    /**
     * The approved directory API can fetch one user by Factor id.
     * Its search is a partial match and cannot prove a pending email belongs
     * to exactly one company-associated account.
     *
     * @return array
     */
    public function registrationLookupCapability()
    {
        return array(
            'automatic' => false,
            'lookup_by_factor_id' => true,
            'lookup_by_email' => false,
            'missing_capability' => 'An approved identity operation must confirm one exact email and its company association before a pending invitation without a Factor user id can be marked registered. Automatic registration detection stays off.'
        );
    }

    /**
     * @return bool
     */
    public function isEnabled()
    {
        return $this->disabledReason() === '';
    }

    /**
     * @param array $invitation
     * @param string $companyName
     * @return array
     */
    public function send(array $invitation, $companyName)
    {
        $email = strtolower(trim(isset($invitation['email']) ? (string) $invitation['email'] : ''));
        $name = trim(isset($invitation['display_name']) ? (string) $invitation['display_name'] : '');
        if ($name === '') {
            $name = 'there';
        }
        $reason = $this->disabledReason($email);
        if ($reason !== '') {
            return array(
                'saved' => true,
                'attempted' => false,
                'accepted' => false,
                'stage' => 'saved',
                'email_status' => 'not_configured',
                'message' => $reason
            );
        }

        $downloadUrl = $this->downloadUrl();
        $companyName = trim((string) $companyName);
        if ($companyName === '') {
            $companyName = 'Your company';
        }
        $subject = "You're invited to eFactor";
        $html = $this->htmlBody($name, $email, $companyName, $downloadUrl);
        $text = $this->textBody($name, $email, $companyName, $downloadUrl);

        try {
            $accepted = (new EmailChannelService())->deliverComposedMessage(
                $this->mailbox(),
                $email,
                $subject,
                $html,
                $text
            );
        } catch (\Throwable $e) {
            return array(
                'saved' => true,
                'attempted' => true,
                'accepted' => false,
                'stage' => 'attempted',
                'email_status' => 'failed',
                'message' => 'The invitation send was attempted and was not accepted.'
            );
        }

        if (!$accepted) {
            return array(
                'saved' => true,
                'attempted' => true,
                'accepted' => false,
                'stage' => 'attempted',
                'email_status' => 'failed',
                'message' => 'The invitation send was attempted and was not accepted.'
            );
        }

        return array(
            'saved' => true,
            'attempted' => true,
            'accepted' => true,
            'stage' => 'accepted',
            'email_status' => 'accepted',
            'message' => 'The mail transport accepted the invitation.'
        );
    }

    /**
     * @param string $email
     * @return string
     */
    public function disabledReason($email = '')
    {
        $flag = strtolower($this->envValue('CS_INVITATION_MAIL_ENABLED'));
        if (!in_array($flag, array('1', 'true', 'on', 'enabled'), true)) {
            return 'Invitation email is saved only. Customer Support mail sending is not enabled.';
        }
        if ($this->downloadUrl() === '') {
            return 'Invitation email is saved only. The eFactor app download URL is not configured.';
        }
        $allow = $this->allowlist();
        if (empty($allow)) {
            return 'Invitation email is saved only. No approved recipient allowlist is configured.';
        }
        if ($email !== '' && !isset($allow[$email])) {
            return 'Invitation email is saved only. This recipient is outside the approved allowlist.';
        }

        return '';
    }

    /**
     * @return array
     */
    protected function mailbox()
    {
        $sink = $this->envValue('CS_INVITATION_SMTP_SINK');
        if ($sink !== '') {
            $parts = explode(':', $sink);
            $host = strtolower(trim($parts[0]));
            $port = isset($parts[1]) ? (int) $parts[1] : 2525;
            if (($host === '127.0.0.1' || $host === 'localhost') && $port > 0 && $port < 65536) {
                return array(
                    'id' => 0,
                    'email_address' => 'invitations@example.invalid',
                    'display_name' => 'eFactor Team',
                    'smtp_host' => $host === 'localhost' ? '127.0.0.1' : $host,
                    'smtp_port' => $port,
                    'smtp_encryption' => 'none',
                    'smtp_username' => 'invitation-sink',
                    'smtp_password_env' => '',
                    'smtp_loopback_sink' => true,
                    'status' => 'Active',
                    'outbound_enabled' => 1
                );
            }
        }

        $mailbox = (new \App\Models\CustomerSupport\EmailChannelModel())->getPrimaryOutboundMailbox();
        if (!$mailbox || empty($mailbox['outbound_enabled'])) {
            throw new \RuntimeException('No Customer Support outbound mailbox is available.');
        }

        return $mailbox;
    }

    /**
     * @return array
     */
    protected function allowlist()
    {
        $raw = $this->envValue('CS_INVITATION_MAIL_ALLOWLIST');
        $allowed = array();
        foreach (explode(',', $raw) as $email) {
            $email = strtolower(trim($email));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $allowed[$email] = true;
            }
        }

        return $allowed;
    }

    /**
     * @return string
     */
    protected function downloadUrl()
    {
        $url = trim($this->envValue('CS_EFACTOR_APP_DOWNLOAD_URL'));
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return '';
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if ($scheme !== 'https' && $scheme !== 'http') {
            return '';
        }

        return $url;
    }

    /**
     * @param string $name
     * @return string
     */
    protected function envValue($name)
    {
        if (isset($_ENV[$name]) && (string) $_ENV[$name] !== '') {
            return trim((string) $_ENV[$name]);
        }
        if (isset($_SERVER[$name]) && (string) $_SERVER[$name] !== '') {
            return trim((string) $_SERVER[$name]);
        }
        $value = getenv($name);

        return $value === false ? '' : trim((string) $value);
    }

    /**
     * @param string $name
     * @param string $email
     * @param string $companyName
     * @param string $downloadUrl
     * @return string
     */
    protected function htmlBody($name, $email, $companyName, $downloadUrl)
    {
        $name = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $email = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
        $companyName = htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8');
        $downloadUrl = htmlspecialchars($downloadUrl, ENT_QUOTES, 'UTF-8');

        return '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
            . '<body style="margin:0;padding:0;background:#f4f6f8;font-family:Arial,sans-serif;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px;">'
            . '<table role="presentation" width="100%" style="max-width:560px;background:#ffffff;border-radius:8px;padding:24px;">'
            . '<tr><td style="font-size:22px;font-weight:700;color:#172033;">You\'re invited to eFactor</td></tr>'
            . '<tr><td style="padding-top:16px;font-size:16px;line-height:1.5;color:#172033;">Hello ' . $name . ',</td></tr>'
            . '<tr><td style="padding-top:12px;font-size:16px;line-height:1.5;color:#172033;">' . $companyName . ' has invited you to access eFactor Customer Support.</td></tr>'
            . '<tr><td style="padding-top:12px;font-size:16px;line-height:1.5;color:#172033;">Download the eFactor application and sign in or create your account using this email address:</td></tr>'
            . '<tr><td style="padding-top:8px;font-size:16px;font-weight:700;color:#172033;">' . $email . '</td></tr>'
            . '<tr><td style="padding-top:20px;"><a href="' . $downloadUrl . '" style="display:inline-block;background:#2457d6;color:#ffffff;text-decoration:none;border-radius:6px;padding:12px 18px;font-size:16px;">Download eFactor App</a></td></tr>'
            . '<tr><td style="padding-top:24px;font-size:14px;color:#526074;">Regards, eFactor Team</td></tr>'
            . '</table></td></tr></table></body></html>';
    }

    /**
     * @param string $name
     * @param string $email
     * @param string $companyName
     * @param string $downloadUrl
     * @return string
     */
    protected function textBody($name, $email, $companyName, $downloadUrl)
    {
        return "You're invited to eFactor\n\n"
            . 'Hello ' . $name . ",\n\n"
            . $companyName . " has invited you to access eFactor Customer Support.\n\n"
            . "Download the eFactor application and sign in or create your account using this email address:\n"
            . $email . "\n\n"
            . "Download eFactor App\n"
            . $downloadUrl . "\n\n"
            . "Regards, eFactor Team\n";
    }
}
