<?php

namespace App\Services\APIGuide;

/**
 * Shared Employee Directory invitation email (E-Factor app download).
 * Matches the approved "You're invited to eFactor" template.
 * PHP 7.4.33 compatible.
 */
class APIGuideEmployeeInvitationEmailBuilder
{
    /**
     * Build invitation subject/html/text for the approved E-Factor app invite.
     *
     * @param string $name
     * @param string $email
     * @param string $companyName
     * @return array{to:string,subject:string,html:string,text:string,apk_url:string}
     */
    public function build($name, $email, $companyName)
    {
        $apk = (new APIGuideEfactorIdentityApiService())->apkUrl();
        $name = trim((string) $name);
        $email = strtolower(trim((string) $email));
        $companyName = trim((string) $companyName);
        if ($companyName === '') {
            $companyName = 'your company';
        }

        $safeName = htmlspecialchars($name !== '' ? $name : 'there', ENT_QUOTES, 'UTF-8');
        $safeCompany = htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8');
        $safeEmail = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
        $safeApk = htmlspecialchars($apk, ENT_QUOTES, 'UTF-8');

        $html = '<div style="background-color:#eeeeef;padding:50px 0;">'
            . '<div style="max-width:640px;margin:0 auto;">'
            . '<div style="color:#fff;text-align:center;background-color:#1d4ed8;padding:30px;border-top-left-radius:3px;border-top-right-radius:3px;margin:0;">'
            . '<h1 style="margin:0;font-size:24px;font-weight:700;">You\'re invited to eFactor</h1></div>'
            . '<div style="padding:28px 24px;background-color:#fff;color:#111827;">'
            . '<p style="margin:0 0 12px;font-size:15px;">Hello ' . $safeName . ',</p>'
            . '<p style="margin:0 0 12px;font-size:14px;line-height:1.6;">' . $safeCompany . ' has invited you to access E-Factor API Guide.</p>'
            . '<p style="margin:0 0 12px;font-size:14px;line-height:1.6;">Download the E-Factor application and sign in or create your account using this email address:</p>'
            . '<p style="margin:0 0 22px;font-size:16px;"><strong style="color:#1d4ed8;">' . $safeEmail . '</strong></p>'
            . '<p style="text-align:center;margin:24px 0;">'
            . '<a href="' . $safeApk . '" style="display:inline-block;background:#1d4ed8;color:#fff;text-decoration:none;padding:12px 22px;border-radius:8px;font-weight:700;">Download E-Factor App</a>'
            . '</p>'
            . '<p style="margin:0 0 8px;color:#64748b;font-size:12px;line-height:1.7;">If the button does not work, copy and open this link:</p>'
            . '<p style="margin:0 0 18px;font-size:12px;line-height:1.7;word-break:break-all;">'
            . '<a href="' . $safeApk . '" style="color:#1d4ed8;text-decoration:underline;">' . $safeApk . '</a></p>'
            . '<p style="margin:18px 0 0;font-size:14px;">Regards,<br>eFactor Team</p>'
            . '</div></div></div>';

        $text = "Hello {$name},\n\n"
            . "{$companyName} has invited you to access E-Factor API Guide.\n\n"
            . "Download the E-Factor application and sign in or create your account using this email address:\n"
            . "{$email}\n\n"
            . "Download E-Factor App:\n{$apk}\n\n"
            . "Regards,\neFactor Team\n";

        return array(
            'to' => $email,
            'subject' => "You're invited to eFactor",
            'html' => $html,
            'text' => $text,
            'apk_url' => $apk,
        );
    }
}
