<?php
/**
 * E-Factor Support — SMTP test email (HTML).
 * Email-safe tables + inline styles. Black / white / natural neutrals only.
 *
 * Expected vars: $fromName, $fromEmail, $toEmail, $sentAt, $subject,
 *                $websiteUrl, $websiteLabel, $helpUrl, $year
 */
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$fromName = $e(isset($fromName) ? $fromName : 'E-Factor Support');
$fromEmail = $e(isset($fromEmail) ? $fromEmail : '');
$toEmail = $e(isset($toEmail) ? $toEmail : '');
$sentAt = $e(isset($sentAt) ? $sentAt : '');
$subject = $e(isset($subject) ? $subject : 'E-Factor Support SMTP Test');
$websiteUrl = isset($websiteUrl) ? (string) $websiteUrl : '';
$websiteLabel = $e(isset($websiteLabel) ? $websiteLabel : 'E-Factor');
$helpUrl = isset($helpUrl) ? (string) $helpUrl : $websiteUrl;
$brandLinkable = !empty($brandLinkable) && $websiteUrl !== '';
$websiteUrlEsc = $e($websiteUrl);
$helpUrlEsc = $e($helpUrl);
$year = $e(isset($year) ? $year : date('Y'));

$ink = '#111111';
$muted = '#6b6560';
$line = '#e6e1da';
$paper = '#f7f4ef';
$card = '#ffffff';
$warm = '#f3efe9';
$dark = '#1a1917';
?>
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="x-apple-disable-message-reformatting" />
<title><?= $subject ?></title>
<style type="text/css">
  body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
  table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; border-collapse: collapse; }
  img { -ms-interpolation-mode: bicubic; border: 0; outline: none; text-decoration: none; display: block; }
  body { margin: 0 !important; padding: 0 !important; width: 100% !important; background: #f0ece6; }
  a { color: <?= $ink ?>; }
  @media screen and (max-width: 620px) {
    .ef-wrap { width: 100% !important; }
    .ef-px { padding-left: 18px !important; padding-right: 18px !important; }
    .ef-card-pad { padding: 22px 18px !important; }
    .ef-hero-title { font-size: 26px !important; line-height: 1.25 !important; }
    .ef-stack { display: block !important; width: 100% !important; }
    .ef-stack-gap { padding-top: 14px !important; }
  }
</style>
</head>
<body style="margin:0;padding:0;background:#f0ece6;">
  <div style="display:none;font-size:1px;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;mso-hide:all;">
    Your E-Factor Support SMTP test email was sent successfully.
  </div>

  <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:#f0ece6;">
    <tr>
      <td align="center" style="padding:28px 14px 36px 14px;">
        <table role="presentation" class="ef-wrap" cellpadding="0" cellspacing="0" border="0" width="600" style="width:600px;max-width:600px;">

          <!-- A. Header -->
          <tr>
            <td style="padding:0 0 14px 0;">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:<?= $card ?>;border:1px solid <?= $line ?>;border-radius:18px;">
                <tr>
                  <td class="ef-card-pad" style="padding:20px 22px;">
                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                      <tr>
                        <td class="ef-stack" valign="middle" style="font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;">
                          <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                              <td valign="middle" style="padding-right:12px;">
                                <div style="width:42px;height:42px;border-radius:50%;background:<?= $dark ?>;color:#ffffff;font-size:18px;line-height:42px;text-align:center;font-family:Segoe UI,Arial,sans-serif;">
                                  &#9673;
                                </div>
                              </td>
                              <td valign="middle">
                                <div style="font-size:15px;font-weight:700;color:<?= $ink ?>;letter-spacing:0.01em;"><?= $fromName ?></div>
                                <div style="margin-top:2px;font-size:12px;color:<?= $muted ?>;">SMTP Test Email</div>
                              </td>
                            </tr>
                          </table>
                        </td>
                        <td class="ef-stack ef-stack-gap" valign="middle" align="right" style="font-family:Georgia,'Times New Roman',serif;text-align:right;">
                          <div style="font-size:13px;letter-spacing:0.28em;color:<?= $ink ?>;font-weight:400;">E&nbsp;-&nbsp;FACTOR</div>
                          <div style="margin-top:4px;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:9px;letter-spacing:0.16em;color:<?= $muted ?>;text-transform:uppercase;">Smarter Support · Happier Customers</div>
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- B. Main message -->
          <tr>
            <td style="padding:0 0 14px 0;">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:<?= $paper ?>;border:1px solid <?= $line ?>;border-radius:18px;">
                <tr>
                  <td class="ef-card-pad" style="padding:34px 28px 30px 28px;">
                    <div style="font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:12px;letter-spacing:0.18em;text-transform:uppercase;color:<?= $muted ?>;margin-bottom:14px;">
                      Hi there,
                    </div>
                    <div class="ef-hero-title" style="font-family:Georgia,'Times New Roman',serif;font-size:32px;line-height:1.22;color:<?= $ink ?>;font-weight:400;">
                      Your E-Factor Support SMTP test email was sent successfully.
                    </div>
                    <div style="margin-top:16px;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:15px;line-height:1.7;color:<?= $muted ?>;max-width:460px;">
                      This email confirms that your E-Factor Support mailbox is able to send outbound emails successfully.
                    </div>
                    <div style="margin-top:22px;">
                      <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                        <tr>
                          <td style="background:<?= $dark ?>;border-radius:999px;padding:10px 18px;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:13px;font-weight:600;color:#ffffff;">
                            SMTP Test Successful
                          </td>
                        </tr>
                      </table>
                    </div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Email details -->
          <tr>
            <td style="padding:0 0 14px 0;">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:<?= $card ?>;border:1px solid <?= $line ?>;border-radius:18px;">
                <tr>
                  <td class="ef-card-pad" style="padding:24px 26px;">
                    <div style="font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:11px;letter-spacing:0.2em;text-transform:uppercase;color:<?= $muted ?>;margin-bottom:16px;">
                      Email Details
                    </div>
                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:14px;border:1px solid <?= $line ?>;border-radius:12px;overflow:hidden;">
                      <tr>
                        <td width="38%" style="padding:14px 16px;background:<?= $warm ?>;color:<?= $muted ?>;border-bottom:1px solid <?= $line ?>;">Support mailbox</td>
                        <td style="padding:14px 16px;color:<?= $ink ?>;font-weight:600;border-bottom:1px solid <?= $line ?>;word-break:break-all;"><?= $fromEmail ?></td>
                      </tr>
                      <tr>
                        <td width="38%" style="padding:14px 16px;background:<?= $warm ?>;color:<?= $muted ?>;border-bottom:1px solid <?= $line ?>;">Recipient</td>
                        <td style="padding:14px 16px;color:<?= $ink ?>;font-weight:600;border-bottom:1px solid <?= $line ?>;word-break:break-all;"><?= $toEmail ?></td>
                      </tr>
                      <tr>
                        <td width="38%" style="padding:14px 16px;background:<?= $warm ?>;color:<?= $muted ?>;border-bottom:1px solid <?= $line ?>;">Sent at</td>
                        <td style="padding:14px 16px;color:<?= $ink ?>;font-weight:600;border-bottom:1px solid <?= $line ?>;"><?= $sentAt ?></td>
                      </tr>
                      <tr>
                        <td width="38%" style="padding:14px 16px;background:<?= $warm ?>;color:<?= $muted ?>;">Purpose</td>
                        <td style="padding:14px 16px;color:<?= $ink ?>;font-weight:600;">Outbound SMTP configuration test</td>
                      </tr>
                    </table>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Notice -->
          <tr>
            <td style="padding:0 0 14px 0;">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:<?= $warm ?>;border:1px solid <?= $line ?>;border-radius:14px;">
                <tr>
                  <td class="ef-card-pad" style="padding:16px 20px;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;">
                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                      <tr>
                        <td valign="top" width="34" style="padding-right:12px;">
                          <div style="width:26px;height:26px;border-radius:50%;background:<?= $dark ?>;color:#ffffff;font-size:13px;line-height:26px;text-align:center;font-weight:700;">i</div>
                        </td>
                        <td valign="middle" style="font-size:13px;line-height:1.6;color:<?= $muted ?>;">
                          This test validates outbound SMTP only. It does not create or update a customer or support ticket.
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- C1. About E-Factor -->
          <tr>
            <td style="padding:0 0 14px 0;">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:<?= $dark ?>;border-radius:18px;">
                <tr>
                  <td class="ef-card-pad" style="padding:30px 28px;">
                    <div style="font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:11px;letter-spacing:0.2em;text-transform:uppercase;color:rgba(255,255,255,0.55);margin-bottom:12px;">
                      About E-Factor
                    </div>
                    <div style="font-family:Georgia,'Times New Roman',serif;font-size:26px;line-height:1.3;color:#ffffff;">
                      Smarter Support. Happier Customers.
                    </div>
                    <div style="margin-top:14px;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:14px;line-height:1.7;color:rgba(255,255,255,0.72);max-width:460px;">
                      E-Factor provides business software, ERP, and support solutions that help organizations run reliable customer service across email, helpdesk, and portal channels.
                    </div>
                    <div style="margin-top:22px;">
                      <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                        <tr>
                          <td style="background:#ffffff;border-radius:999px;">
                            <?php if ($brandLinkable) { ?>
                            <a href="<?= $websiteUrlEsc ?>" style="display:inline-block;padding:11px 20px;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:13px;font-weight:700;color:<?= $ink ?>;text-decoration:none;">
                              Learn More&nbsp;&rarr;
                            </a>
                            <?php } else { ?>
                            <span style="display:inline-block;padding:11px 20px;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:13px;font-weight:700;color:<?= $ink ?>;">
                              E-Factor Support
                            </span>
                            <?php } ?>
                          </td>
                        </tr>
                      </table>
                    </div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- C2. What this email confirms -->
          <tr>
            <td style="padding:0 0 14px 0;">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:<?= $card ?>;border:1px solid <?= $line ?>;border-radius:18px;">
                <tr>
                  <td class="ef-card-pad" style="padding:26px 26px;">
                    <div style="font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:11px;letter-spacing:0.2em;text-transform:uppercase;color:<?= $muted ?>;margin-bottom:10px;">
                      What This Email Confirms
                    </div>
                    <div style="font-family:Georgia,'Times New Roman',serif;font-size:22px;line-height:1.3;color:<?= $ink ?>;margin-bottom:14px;">
                      Your support mailbox configuration is working.
                    </div>
                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:14px;color:<?= $muted ?>;">
                      <tr>
                        <td style="padding:8px 0;border-bottom:1px solid <?= $line ?>;">
                          <span style="color:<?= $ink ?>;font-weight:700;">&#10003;</span>&nbsp;&nbsp;Outbound SMTP delivery is reachable
                        </td>
                      </tr>
                      <tr>
                        <td style="padding:8px 0;border-bottom:1px solid <?= $line ?>;">
                          <span style="color:<?= $ink ?>;font-weight:700;">&#10003;</span>&nbsp;&nbsp;Support mailbox From identity can send mail
                        </td>
                      </tr>
                      <tr>
                        <td style="padding:8px 0;">
                          <span style="color:<?= $ink ?>;font-weight:700;">&#10003;</span>&nbsp;&nbsp;No ticket, customer, or SLA record was created
                        </td>
                      </tr>
                    </table>
                    <div style="margin-top:20px;">
                      <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                        <tr>
                          <td style="background:<?= $dark ?>;border-radius:999px;">
                            <span style="display:inline-block;padding:11px 20px;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:13px;font-weight:700;color:#ffffff;">
                              All Set&nbsp;&#10003;
                            </span>
                          </td>
                        </tr>
                      </table>
                    </div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- C3. Need help -->
          <tr>
            <td style="padding:0 0 14px 0;">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:<?= $card ?>;border:1px solid <?= $line ?>;border-radius:18px;">
                <tr>
                  <td class="ef-card-pad" style="padding:26px 26px;">
                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                      <tr>
                        <td class="ef-stack" valign="top" style="font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;">
                          <div style="font-size:11px;letter-spacing:0.2em;text-transform:uppercase;color:<?= $muted ?>;margin-bottom:10px;">
                            Need Help?
                          </div>
                          <div style="font-family:Georgia,'Times New Roman',serif;font-size:22px;line-height:1.3;color:<?= $ink ?>;margin-bottom:10px;">
                            Continue from the support desk.
                          </div>
                          <div style="font-size:14px;line-height:1.7;color:<?= $muted ?>;max-width:340px;">
                            You can continue configuring or testing the support channel from the Customer Support Email module, or visit the Help Center for setup guidance.
                          </div>
                        </td>
                        <td class="ef-stack ef-stack-gap" valign="middle" align="right" style="text-align:right;">
                          <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="right">
                            <tr>
                              <td style="background:<?= $dark ?>;border-radius:999px;">
                                <?php if ($brandLinkable && $helpUrlEsc !== '') { ?>
                                <a href="<?= $helpUrlEsc ?>" style="display:inline-block;padding:12px 18px;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:13px;font-weight:700;color:#ffffff;text-decoration:none;">
                                  Contact Support&nbsp;&rarr;
                                </a>
                                <?php } else { ?>
                                <span style="display:inline-block;padding:12px 18px;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:13px;font-weight:700;color:#ffffff;">
                                  E-Factor Support
                                </span>
                                <?php } ?>
                              </td>
                            </tr>
                          </table>
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- C4. Trust / closing -->
          <tr>
            <td style="padding:0 0 14px 0;">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:<?= $paper ?>;border:1px solid <?= $line ?>;border-radius:18px;">
                <tr>
                  <td class="ef-card-pad" style="padding:24px 26px;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;">
                    <div style="font-size:11px;letter-spacing:0.2em;text-transform:uppercase;color:<?= $muted ?>;margin-bottom:10px;">
                      Support Experience
                    </div>
                    <div style="font-family:Georgia,'Times New Roman',serif;font-size:18px;line-height:1.45;color:<?= $ink ?>;">
                      Clear, reliable communication is at the heart of every E-Factor Support conversation.
                    </div>
                    <div style="margin-top:14px;font-size:14px;line-height:1.7;color:<?= $muted ?>;">
                      Thank you for verifying your mailbox.<br />
                      — E-Factor Support Team
                    </div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td style="padding:8px 8px 0 8px;">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                <tr>
                  <td align="left" class="ef-stack" style="font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;padding-bottom:10px;">
                    <div style="font-size:13px;font-weight:700;color:<?= $ink ?>;"><?= $fromName ?></div>
                    <div style="margin-top:3px;font-size:11px;letter-spacing:0.12em;text-transform:uppercase;color:<?= $muted ?>;">Smarter Support · Happier Customers</div>
                  </td>
                  <td align="right" class="ef-stack ef-stack-gap" style="font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;padding-bottom:10px;">
                    <?php if ($brandLinkable) { ?>
                    <a href="<?= $websiteUrlEsc ?>" style="font-size:12px;color:<?= $muted ?>;text-decoration:none;"><?= $websiteLabel ?></a>
                    <?php } else { ?>
                    <span style="font-size:12px;color:<?= $muted ?>;"><?= $websiteLabel ?></span>
                    <?php } ?>
                  </td>
                </tr>
                <tr>
                  <td colspan="2" style="padding-top:8px;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:11px;line-height:1.6;color:#9a948c;">
                    This is an automated email from E-Factor Support. Please do not reply to this email.<br />
                    &copy; <?= $year ?> E-Factor. All rights reserved.
                  </td>
                </tr>
              </table>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
