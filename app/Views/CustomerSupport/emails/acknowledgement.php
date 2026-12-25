<?php
/**
 * E-Factor Support — ticket acknowledgement email (HTML).
 * Email-safe tables + inline styles. Black / white / charcoal / warm stone.
 *
 * Expected vars: $customerName, $companyName, $ticketNumber, $ticketIssue,
 *                $ticketDetails, $ticketPriority, $ticketStatus, $raisedDate,
 *                $supportEmail, $brandLabel, $brandUrl, $brandLinkable, $year
 */
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$customerName = $e(isset($customerName) ? $customerName : 'Customer');
$companyName = $e(isset($companyName) ? $companyName : '—');
$ticketNumber = $e(isset($ticketNumber) ? $ticketNumber : '');
$ticketIssue = $e(isset($ticketIssue) ? $ticketIssue : 'Support request');
$ticketDetails = isset($ticketDetailsHtml) ? (string) $ticketDetailsHtml : $e(isset($ticketDetails) ? $ticketDetails : '');
$ticketPriority = $e(isset($ticketPriority) ? $ticketPriority : 'Medium');
$ticketStatus = $e(isset($ticketStatus) ? $ticketStatus : 'Open');
$raisedDate = $e(isset($raisedDate) ? $raisedDate : '');
$supportEmail = $e(isset($supportEmail) ? $supportEmail : '');
$brandLabel = $e(isset($brandLabel) ? $brandLabel : 'E-Factor');
$brandUrl = $e(isset($brandUrl) ? $brandUrl : '');
$brandLinkable = !empty($brandLinkable) && $brandUrl !== '';
$year = $e(isset($year) ? $year : date('Y'));

$ink = '#111111';
$charcoal = '#2a2826';
$muted = '#6b6560';
$line = '#e6e1da';
$paper = '#f7f4ef';
$card = '#ffffff';
$warm = '#f3efe9';
$dark = '#1a1917';
$supportMailto = $supportEmail !== '' ? ('mailto:' . $supportEmail) : '';
?>
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="x-apple-disable-message-reformatting" />
<title>Ticket Acknowledgement</title>
<style type="text/css">
  body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
  table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; border-collapse: collapse; }
  img { -ms-interpolation-mode: bicubic; border: 0; outline: none; text-decoration: none; }
  body { margin: 0 !important; padding: 0 !important; width: 100% !important; background: #f0ece6; }
  a { color: <?= $ink ?>; }
  @media screen and (max-width: 620px) {
    .ef-wrap { width: 100% !important; }
    .ef-px { padding-left: 18px !important; padding-right: 18px !important; }
    .ef-card-pad { padding: 22px 18px !important; }
    .ef-hero-title { font-size: 28px !important; line-height: 1.25 !important; }
    .ef-stack { display: block !important; width: 100% !important; }
    .ef-stack-gap { padding-top: 14px !important; }
  }
</style>
</head>
<body style="margin:0;padding:0;background:#f0ece6;">
  <div style="display:none;font-size:1px;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;mso-hide:all;">
    We received your support request. Ticket <?= $ticketNumber ?> is confirmed.
  </div>

  <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:#f0ece6;">
    <tr>
      <td align="center" style="padding:28px 14px 36px 14px;">
        <table role="presentation" class="ef-wrap" cellpadding="0" cellspacing="0" border="0" width="600" style="width:600px;max-width:600px;">

          <!-- Brand -->
          <tr>
            <td style="padding:0 0 14px 0;">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:<?= $card ?>;border:1px solid <?= $line ?>;border-radius:16px;">
                <tr>
                  <td class="ef-card-pad" style="padding:20px 22px;">
                    <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                      <tr>
                        <td valign="middle" style="padding-right:12px;">
                          <div style="width:42px;height:42px;border-radius:50%;background:<?= $dark ?>;color:#ffffff;font-size:18px;line-height:42px;text-align:center;font-family:Georgia,Times New Roman,serif;">
                            E
                          </div>
                        </td>
                        <td valign="middle" style="font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;">
                          <div style="font-size:18px;font-weight:700;color:<?= $ink ?>;letter-spacing:0.01em;">E-Factor Support</div>
                          <div style="margin-top:2px;font-size:12px;color:<?= $muted ?>;">Customer acknowledgement</div>
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Hero -->
          <tr>
            <td style="padding:0 0 14px 0;">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:<?= $dark ?>;border:1px solid <?= $dark ?>;border-radius:16px;">
                <tr>
                  <td class="ef-px" align="center" style="padding:34px 28px 36px 28px;">
                    <div style="width:56px;height:56px;border-radius:50%;background:#ffffff;color:<?= $dark ?>;font-size:26px;line-height:56px;font-family:Segoe UI,Arial,sans-serif;font-weight:700;">
                      &#10003;
                    </div>
                    <div class="ef-hero-title" style="margin-top:18px;font-family:Georgia,Times New Roman,serif;font-size:34px;line-height:1.2;font-weight:700;color:#ffffff;">
                      Thank you
                    </div>
                    <div style="margin-top:10px;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:15px;line-height:1.55;color:#d8d2ca;max-width:420px;">
                      We have received your support request and created a ticket for our team.
                    </div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Greeting -->
          <tr>
            <td style="padding:0 0 14px 0;">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:<?= $card ?>;border:1px solid <?= $line ?>;border-radius:16px;">
                <tr>
                  <td class="ef-card-pad" style="padding:26px 28px;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;color:<?= $charcoal ?>;">
                    <div style="font-size:16px;line-height:1.6;color:<?= $ink ?>;">
                      Dear <strong><?= $customerName ?></strong>,
                    </div>
                    <div style="margin-top:12px;font-size:14px;line-height:1.75;color:<?= $muted ?>;">
                      Thank you for reaching out. Your support ticket has been created successfully.
                      Please keep the ticket number below for your records. You can reply to this email
                      to add more information to the same ticket.
                    </div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Ticket summary card -->
          <tr>
            <td style="padding:0 0 14px 0;">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:<?= $card ?>;border:1px solid <?= $line ?>;border-radius:16px;">
                <tr>
                  <td class="ef-card-pad" style="padding:22px 28px 8px 28px;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:12px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:<?= $muted ?>;">
                    Ticket Summary
                  </td>
                </tr>
                <tr>
                  <td class="ef-card-pad" style="padding:0 28px 24px 28px;">
                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:<?= $warm ?>;border:1px solid <?= $line ?>;border-radius:12px;">
                      <tr>
                        <td style="padding:18px 20px;">
                          <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:14px;color:<?= $charcoal ?>;">
                            <tr>
                              <td class="ef-stack" width="50%" valign="top" style="padding:8px 10px 8px 0;">
                                <div style="color:<?= $muted ?>;font-size:12px;margin-bottom:4px;">Ticket Number</div>
                                <div style="font-weight:700;color:<?= $ink ?>;"><?= $ticketNumber ?></div>
                              </td>
                              <td class="ef-stack ef-stack-gap" width="50%" valign="top" style="padding:8px 0;">
                                <div style="color:<?= $muted ?>;font-size:12px;margin-bottom:4px;">Raised On</div>
                                <div style="font-weight:600;color:<?= $ink ?>;"><?= $raisedDate ?></div>
                              </td>
                            </tr>
                            <tr>
                              <td class="ef-stack" width="50%" valign="top" style="padding:8px 10px 8px 0;">
                                <div style="color:<?= $muted ?>;font-size:12px;margin-bottom:4px;">Priority</div>
                                <div style="font-weight:600;color:<?= $ink ?>;"><?= $ticketPriority ?></div>
                              </td>
                              <td class="ef-stack ef-stack-gap" width="50%" valign="top" style="padding:8px 0;">
                                <div style="color:<?= $muted ?>;font-size:12px;margin-bottom:4px;">Status</div>
                                <div style="font-weight:600;color:<?= $ink ?>;"><?= $ticketStatus ?></div>
                              </td>
                            </tr>
                            <tr>
                              <td colspan="2" style="padding:10px 0 0 0;">
                                <div style="color:<?= $muted ?>;font-size:12px;margin-bottom:4px;">Issue</div>
                                <div style="font-weight:600;color:<?= $ink ?>;line-height:1.5;"><?= $ticketIssue ?></div>
                              </td>
                            </tr>
                            <tr>
                              <td class="ef-stack" width="50%" valign="top" style="padding:14px 10px 0 0;">
                                <div style="color:<?= $muted ?>;font-size:12px;margin-bottom:4px;">Customer</div>
                                <div style="font-weight:600;color:<?= $ink ?>;"><?= $customerName ?></div>
                              </td>
                              <td class="ef-stack ef-stack-gap" width="50%" valign="top" style="padding:14px 0 0 0;">
                                <div style="color:<?= $muted ?>;font-size:12px;margin-bottom:4px;">Company</div>
                                <div style="font-weight:600;color:<?= $ink ?>;"><?= $companyName ?></div>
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

          <!-- Details -->
          <tr>
            <td style="padding:0 0 14px 0;">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:<?= $card ?>;border:1px solid <?= $line ?>;border-radius:16px;">
                <tr>
                  <td class="ef-card-pad" style="padding:22px 28px 24px 28px;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;">
                    <div style="font-size:12px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:<?= $muted ?>;margin-bottom:12px;">
                      Ticket Details
                    </div>
                    <div style="font-size:14px;line-height:1.75;color:<?= $charcoal ?>;background:<?= $paper ?>;border:1px solid <?= $line ?>;border-radius:12px;padding:16px 18px;">
                      <?= $ticketDetails ?>
                    </div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Guidance + signature -->
          <tr>
            <td style="padding:0 0 14px 0;">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:<?= $card ?>;border:1px solid <?= $line ?>;border-radius:16px;">
                <tr>
                  <td class="ef-card-pad" style="padding:24px 28px;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;">
                    <div style="font-size:14px;line-height:1.7;color:<?= $muted ?>;">
                      We appreciate your patience. Our support team will get back to you as soon as possible.
                      Reply to this email to continue the conversation on the same ticket.
                    </div>
                    <div style="margin-top:20px;font-size:14px;line-height:1.7;color:<?= $ink ?>;">
                      Regards,<br />
                      <strong>E-Factor Support</strong><?php if ($supportEmail !== '') { ?><br />
                      <a href="<?= $supportMailto ?>" style="color:<?= $ink ?>;text-decoration:underline;"><?= $supportEmail ?></a><?php } ?>
                    </div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td align="center" style="padding:8px 10px 0 10px;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;">
              <div style="font-size:12px;line-height:1.6;color:<?= $muted ?>;">
                Support powered by
                <?php if ($brandLinkable) { ?>
                  <a href="<?= $brandUrl ?>" style="color:<?= $ink ?>;text-decoration:none;font-weight:600;"><?= $brandLabel ?></a>
                <?php } else { ?>
                  <span style="color:<?= $ink ?>;font-weight:600;"><?= $brandLabel ?></span>
                <?php } ?>
              </div>
              <div style="margin-top:8px;font-size:11px;color:#9a948c;">
                E-Factor &copy; <?= $year ?>. All rights reserved.
              </div>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
