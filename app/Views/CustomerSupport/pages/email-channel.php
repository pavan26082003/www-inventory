<?php

$ready = !empty($ready);
$mailboxes = isset($mailboxes) && is_array($mailboxes) ? $mailboxes : array();
$emailStats = isset($emailStats) && is_array($emailStats) ? $emailStats : array();
$emailMessages = isset($emailMessages) && is_array($emailMessages) ? $emailMessages : array();
$emailProducts = isset($emailProducts) && is_array($emailProducts) ? $emailProducts : array();
$emailTeams = isset($emailTeams) && is_array($emailTeams) ? $emailTeams : array();
$testRecipients = isset($testRecipients) && is_array($testRecipients) ? $testRecipients : array();
$providerPresets = isset($providerPresets) && is_array($providerPresets) ? $providerPresets : array();
$imapAvailable = !empty($imapAvailable);
$credentialEncryptionReady = !empty($credentialEncryptionReady);
$testToEmail = isset($test_to_email) ? trim((string) $test_to_email) : '';
$testSubject = isset($test_subject) ? trim((string) $test_subject) : '';

$authorization = isset($authorization) && is_array($authorization) ? $authorization : array();
$permissions = isset($authorization['permissions']) && is_array($authorization['permissions'])
    ? $authorization['permissions']
    : array('__all__' => true);
$all = !empty($authorization['compatibility_mode']) || !empty($permissions['__all__']);
$can = function ($key) use ($all, $permissions) {
    return $all || !empty($permissions[$key]);
};
$canManage = $can('email.manage');
$canProcess = $can('email.process');

$success = isset($customer_support_success) ? $customer_support_success : session()->getFlashdata('customer_support_success');
$error = isset($customer_support_error) ? $customer_support_error : session()->getFlashdata('customer_support_error');
$newMailCheck = isset($new_mail_check) && is_array($new_mail_check) ? $new_mail_check : session()->getFlashdata('cs_new_mail_check');
if (!is_array($newMailCheck)) {
    $newMailCheck = null;
}

$stats = array(
    'mailboxes' => isset($emailStats['mailboxes']) ? (int) $emailStats['mailboxes'] : count($mailboxes),
    'inbound_today' => isset($emailStats['inbound_today']) ? (int) $emailStats['inbound_today'] : 0,
    'queued' => isset($emailStats['queued']) ? (int) $emailStats['queued'] : 0,
    'failed' => isset($emailStats['failed']) ? (int) $emailStats['failed'] : 0,
    'inbound_7d' => isset($emailStats['inbound_7d']) ? (int) $emailStats['inbound_7d'] : 0,
    'outbound_7d' => isset($emailStats['outbound_7d']) ? (int) $emailStats['outbound_7d'] : 0,
    'outbound_sent_7d' => isset($emailStats['outbound_sent_7d']) ? (int) $emailStats['outbound_sent_7d'] : 0,
    'outbound_failed_7d' => isset($emailStats['outbound_failed_7d']) ? (int) $emailStats['outbound_failed_7d'] : 0,
    'outbound_pending_7d' => isset($emailStats['outbound_pending_7d']) ? (int) $emailStats['outbound_pending_7d'] : 0,
    'delivery_success' => array_key_exists('delivery_success', $emailStats) ? $emailStats['delivery_success'] : null,
    'queued_oldest' => isset($emailStats['queued_oldest']) ? (string) $emailStats['queued_oldest'] : '',
    'queued_unattempted' => isset($emailStats['queued_unattempted']) ? (int) $emailStats['queued_unattempted'] : 0
);

$defaultMailbox = null;
foreach ($mailboxes as $mb) {
    if (!empty($mb['is_default']) && (!isset($mb['status']) || $mb['status'] === 'Active')) {
        $defaultMailbox = $mb;
        break;
    }
}
if ($defaultMailbox === null && !empty($mailboxes)) {
    $defaultMailbox = $mailboxes[0];
}
$defaultMailboxId = $defaultMailbox && !empty($defaultMailbox['id']) ? (int) $defaultMailbox['id'] : 0;
$canSendTest = $canProcess && $ready && $defaultMailboxId > 0;

$presetsJson = htmlspecialchars(json_encode($providerPresets), ENT_QUOTES, 'UTF-8');
$csEmailAwait = isset($csJsonEndpoint) && (string) $csJsonEndpoint !== '';
$csEmailMark = $csEmailAwait ? '...' : null;
?>

<style>
.cs-email-page{width:100%;color:var(--cs-text)}
.cs-email-head{display:flex;justify-content:space-between;gap:20px;align-items:flex-start;margin-bottom:18px}
.cs-email-title{margin:0;font-size:26px;font-weight:750}
.cs-email-sub{margin:6px 0 0;color:var(--cs-text-muted);font-size:13px;line-height:1.6}
.cs-email-actions{display:flex;gap:8px;flex-wrap:wrap}
.cs-email-btn{height:36px;padding:0 13px;border:1px solid #d3dbe8;border-radius:10px;background:var(--cs-surface);color:#475569;font:600 12.5px inherit;cursor:pointer}
.cs-email-btn:hover{background:#f8fafc}
.cs-email-btn.primary{border-color:var(--cs-brand);background:var(--cs-brand);color:#fff}
.cs-email-btn.primary:hover{background:var(--cs-brand-strong)}
.cs-email-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:14px;align-items:stretch}
.cs-email-kpi{display:flex;align-items:flex-start;gap:12px;height:100%;min-height:108px;padding:14px;border:1px solid var(--cs-border);border-radius:var(--cs-radius-sm);background:var(--cs-surface);box-shadow:var(--cs-shadow-sm);box-sizing:border-box}
.cs-email-kpi-icon,.cs-panel-icon{width:42px;height:42px;flex:0 0 42px;display:grid;place-items:center;border-radius:10px;background:var(--cs-brand-soft);color:var(--cs-brand);line-height:0}
.cs-email-kpi-icon svg,.cs-panel-icon svg{display:block;width:20px;height:20px}
.cs-email-kpi-icon.green,.cs-panel-icon.green{background:color-mix(in srgb, var(--cs-success) 16%, var(--cs-surface));color:var(--cs-success)}
.cs-email-kpi-icon.purple,.cs-panel-icon.purple{background:color-mix(in srgb, #7c3aed 16%, var(--cs-surface));color:#7c3aed}
.cs-email-kpi-icon.blue,.cs-panel-icon.blue{background:color-mix(in srgb, #2563eb 16%, var(--cs-surface));color:#2563eb}
.cs-email-kpi-icon.amber,.cs-panel-icon.amber{background:color-mix(in srgb, var(--cs-warning) 16%, var(--cs-surface));color:var(--cs-warning)}
.cs-email-kpi-icon.orange,.cs-panel-icon.orange{background:color-mix(in srgb, var(--cs-warning) 18%, var(--cs-surface));color:var(--cs-warning)}
.cs-email-kpi-icon.rose,.cs-panel-icon.rose{background:color-mix(in srgb, var(--cs-danger) 14%, var(--cs-surface));color:var(--cs-danger)}
.cs-email-kpi-copy,.cs-email-card-copy{display:flex;flex-direction:column;align-items:flex-start;min-width:0;flex:1 1 auto}
.cs-email-kpi-copy>span{display:block;min-height:16px;color:var(--cs-text-muted);font-size:12px;font-weight:650;line-height:16px}
.cs-email-kpi-copy>strong{display:block;margin-top:6px;min-height:26px;font-size:22px;line-height:26px;color:var(--cs-text)}
.cs-email-kpi-copy>em{display:block;margin-top:6px;font-style:normal;color:var(--cs-text-muted);font-size:11.5px;line-height:1.45}
.cs-email-head-main{display:flex;align-items:flex-start;gap:12px;min-width:0}
.cs-email-split{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-top:14px}
.cs-email-triple{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-top:14px}
.cs-email-kv{display:grid;grid-template-columns:140px minmax(0,1fr);gap:6px 10px;font-size:13px}
.cs-email-kv span{color:var(--cs-text-muted)}
.cs-email-empty{padding:18px;color:var(--cs-text-muted);font-size:13px;line-height:1.5}
@media(max-width:1100px){.cs-email-kpis,.cs-email-triple{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:760px){.cs-email-kpis,.cs-email-split,.cs-email-triple{grid-template-columns:1fr}}
.cs-email-btn.warn{border-color:#f59e0b;color:#b45309}
.cs-email-btn.danger{border-color:#fecaca;color:#b91c1c}
.cs-email-btn:disabled{opacity:.55;cursor:not-allowed}
.cs-email-notice{padding:11px 13px;border-radius:12px;margin-bottom:14px;font-size:12.5px;font-weight:650}
.cs-email-notice.success{background:#ecfdf5;border:1px solid #bbf7d0;color:#047857}
.cs-email-notice.error{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c}
.cs-new-mail-panel{margin-bottom:14px;padding:16px 18px;border:1px solid #e7e2da;border-radius:14px;background:var(--cs-surface)}
.cs-new-mail-panel.has-mail{border-color:#bbf7d0;background:#f0fdf4}
.cs-new-mail-panel.no-mail{border-color:#e7e2da;background:#fafaf9}
.cs-new-mail-title{margin:0 0 8px;font-size:15px;font-weight:750;color:#111}
.cs-new-mail-meta{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-top:10px}
.cs-new-mail-meta>div{padding:10px;border-radius:10px;background:rgba(255,255,255,.85);border:1px solid #ece7e0}
.cs-new-mail-meta span{display:block;font-size:10.5px;color:#94a3b8;text-transform:uppercase;font-weight:750}
.cs-new-mail-meta strong{display:block;margin-top:4px;font-size:16px;color:#111}
.cs-new-mail-note{margin:10px 0 0;font-size:12px;color:var(--cs-text-muted)}
.cs-email-warning{margin-bottom:14px;padding:12px 14px;border:1px solid #fde68a;border-radius:12px;background:#fffbeb;color:#92400e;font-size:12.5px;line-height:1.55}
.cs-email-info{margin-bottom:14px;padding:12px 14px;border:1px solid #e7e2da;border-radius:12px;background:#f7f4ef;color:#57534e;font-size:12.5px;line-height:1.6}
.cs-email-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:16px}
.cs-email-stat{padding:14px;border:1px solid #e4e9f2;border-radius:12px;background:var(--cs-surface)}
.cs-email-stat-label{font-size:11px;font-weight:750;text-transform:uppercase;color:#94a3b8;letter-spacing:.04em}
.cs-email-stat-value{margin-top:7px;font-size:22px;font-weight:750}
.cs-email-grid{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(320px,.8fr);gap:14px;align-items:start}
.cs-email-card{border:1px solid #e4e9f2;border-radius:14px;background:var(--cs-surface);overflow:hidden}
.cs-email-card-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;padding:14px 16px;border-bottom:1px solid #eef1f7}
.cs-email-card-title{margin:0;min-height:18px;font-size:13.5px;font-weight:750;line-height:18px}
.cs-email-card-sub{margin-top:4px;font-size:12px;color:#94a3b8;line-height:1.45}
.cs-email-card-body{padding:16px}
.cs-mailbox{padding:16px;border:1px solid #ebe6df;border-radius:14px;background:linear-gradient(180deg,#fff,#fbfaf8);margin-bottom:12px}
.cs-mailbox:last-child{margin-bottom:0}
.cs-mailbox-top{display:flex;justify-content:space-between;gap:12px}
.cs-mailbox-name{font-size:15px;font-weight:750}
.cs-mailbox-email{margin-top:3px;font-size:12.5px;color:var(--cs-text-muted)}
.cs-badges{display:flex;gap:5px;flex-wrap:wrap;margin-top:10px}
.cs-badge{display:inline-flex;padding:4px 8px;border-radius:999px;font-size:10.5px;font-weight:750;background:#f1f5f9;color:#475569}
.cs-badge.ok{background:#ecfdf5;color:#047857}
.cs-badge.blue{background:#f1f5f9;color:#111}
.cs-badge.warn{background:#fff7ed;color:#c2410c}
.cs-mailbox-meta{display:grid;grid-template-columns:repeat(2,1fr);gap:8px;margin-top:12px}
.cs-mailbox-meta>div{padding:9px;border-radius:10px;background:#f8fafc}
.cs-mailbox-meta span{display:block;font-size:10.5px;color:#94a3b8;text-transform:uppercase;font-weight:750}
.cs-mailbox-meta strong{display:block;margin-top:4px;font-size:12px;color:#334155;word-break:break-word}
.cs-mailbox-actions{display:flex;gap:6px;flex-wrap:wrap;margin-top:12px}
.cs-email-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px}
.cs-field.full{grid-column:1/-1}
.cs-field label{display:block;margin-bottom:5px;font-size:11px;font-weight:750;color:#475569}
.cs-field input,.cs-field select,.cs-field textarea{width:100%;padding:0 10px;border:1px solid #d3dbe8;border-radius:10px;background:var(--cs-surface);color:#334155;font:12.5px inherit;box-sizing:border-box}
.cs-field input,.cs-field select{height:38px}
.cs-field textarea{min-height:112px;padding:10px;resize:vertical;line-height:1.55}
.cs-checks{display:flex;gap:8px;flex-wrap:wrap}
.cs-check{display:flex;align-items:center;gap:7px;padding:9px 10px;border:1px solid #e4e9f2;border-radius:10px;background:#f8fafc;font-size:11px;font-weight:650;color:#475569}
.cs-check input{width:auto;height:auto}
.cs-secret-note{grid-column:1/-1;padding:10px;border-radius:10px;background:#f8fafc;color:var(--cs-text-muted);font-size:11.5px;line-height:1.55}
.cs-email-table-wrap{overflow:auto}
.cs-email-table{width:100%;min-width:900px;border-collapse:collapse}
.cs-email-table th{padding:10px 12px;background:#f8fafc;border-bottom:1px solid #e4e9f2;color:#94a3b8;font-size:10.5px;text-transform:uppercase;text-align:left}
.cs-email-table td{padding:11px 12px;border-bottom:1px solid #f1f5f9;font-size:12px;color:#475569;vertical-align:top}
.cs-email-table tbody tr.cs-email-row{cursor:pointer;transition:background .15s ease}
.cs-email-table tbody tr.cs-email-row:hover{background:#f8fafc}
.cs-email-table tbody tr.cs-email-row.is-active{background:#f1f5f9}
.cs-email-subject{font-weight:700;color:#1e293b;max-width:300px}
.cs-email-ticket{font-weight:700;color:#111}
.cs-email-empty{padding:34px;text-align:center;color:#94a3b8;font-size:12.5px}
.cs-section-space{margin-top:14px}
.cs-test-mail-stack{display:grid;gap:10px}
.cs-test-mail-row{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.2fr);gap:10px}
.cs-test-note{margin-top:9px;color:var(--cs-text-muted);font-size:11.5px;line-height:1.55}
.cs-msg-drawer-backdrop{position:fixed;inset:0;z-index:10040;background:rgba(15,23,42,.42);opacity:0;pointer-events:none;transition:opacity .18s ease}
.cs-msg-drawer-backdrop.open{opacity:1;pointer-events:auto}
.cs-msg-drawer{position:fixed;top:0;right:0;z-index:10050;width:min(620px,100%);height:100%;background:var(--cs-surface);box-shadow:-18px 0 48px rgba(15,23,42,.18);transform:translateX(100%);transition:transform .2s ease;display:flex;flex-direction:column}
.cs-msg-drawer.open{transform:translateX(0)}
.cs-msg-drawer-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;padding:18px 20px;border-bottom:1px solid #eef1f7}
.cs-msg-drawer-title{margin:0;font-size:16px;font-weight:750;color:var(--cs-text)}
.cs-msg-drawer-sub{margin-top:4px;font-size:12px;color:#94a3b8;line-height:1.5;word-break:break-word}
.cs-msg-drawer-body{flex:1;overflow:auto;padding:18px 20px 28px}
.cs-msg-section{margin-bottom:18px;padding:14px 15px;border:1px solid #e7e2da;border-radius:14px;background:#fcfcfb}
.cs-msg-section-title{margin:0 0 12px;font-size:11px;font-weight:750;letter-spacing:.08em;text-transform:uppercase;color:#94a3b8}
.cs-msg-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 14px}
.cs-msg-field span{display:block;font-size:10.5px;font-weight:750;text-transform:uppercase;letter-spacing:.04em;color:#94a3b8}
.cs-msg-field strong{display:block;margin-top:4px;font-size:12.5px;font-weight:650;color:#334155;word-break:break-word;line-height:1.45}
.cs-msg-field.full{grid-column:1/-1}
.cs-msg-error{margin-top:10px;padding:11px 12px;border-radius:10px;border:1px solid #fecaca;background:#fef2f2;color:#b91c1c;font-size:12px;line-height:1.55;white-space:pre-wrap}
.cs-msg-tabs{display:flex;gap:6px;margin-bottom:12px}
.cs-msg-tab{height:32px;padding:0 12px;border:1px solid #d3dbe8;border-radius:999px;background:var(--cs-surface);color:var(--cs-text-muted);font:650 12px inherit;cursor:pointer}
.cs-msg-tab.active{border-color:#111;background:#111;color:#fff}
.cs-msg-preview-frame{width:100%;min-height:420px;height:min(58vh,560px);border:1px solid #e6e1da;border-radius:12px;background:#f7f4ef}
.cs-msg-plain{margin:0;padding:14px 15px;border:1px solid #e6e1da;border-radius:12px;background:var(--cs-surface);color:#334155;font:12.5px/1.65 ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;white-space:pre-wrap;word-break:break-word;max-height:min(58vh,560px);overflow:auto}
.cs-msg-empty{padding:18px;border:1px dashed #e4e9f2;border-radius:12px;color:#94a3b8;font-size:12.5px;text-align:center}
.cs-msg-ticket-actions{display:flex;gap:8px;flex-wrap:wrap}
.cs-msg-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
.cs-msg-action-note{margin-top:10px;font-size:11.5px;color:var(--cs-text-muted);line-height:1.5}
.cs-msg-banner{margin-bottom:14px;padding:11px 12px;border-radius:10px;font-size:12.5px;font-weight:650;line-height:1.5}
.cs-msg-banner.success{background:#ecfdf5;border:1px solid #bbf7d0;color:#047857}
.cs-msg-banner.error{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c}
.cs-msg-confirm-box{width:min(460px,100%);border-radius:16px;background:var(--cs-surface);box-shadow:0 30px 80px rgba(15,23,42,.25);overflow:hidden}
.cs-msg-confirm-meta{margin:0;padding:0;list-style:none}
.cs-msg-confirm-meta li{padding:8px 0;border-bottom:1px solid #f1f5f9;font-size:12.5px;color:#475569;line-height:1.5}
.cs-msg-confirm-meta li:last-child{border-bottom:0}
.cs-msg-confirm-meta strong{display:inline-block;min-width:64px;color:var(--cs-text)}
.cs-msg-loading,.cs-msg-error-banner{padding:14px;border-radius:12px;font-size:12.5px;line-height:1.55}
.cs-msg-loading{background:#f8fafc;border:1px solid #e4e9f2;color:var(--cs-text-muted)}
.cs-msg-error-banner{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c}
.cs-modal{position:fixed;inset:0;z-index:9999;display:none;align-items:center;justify-content:center;padding:20px;background:rgba(15,23,42,.44)}
.cs-modal.open{display:flex}
.cs-modal-box{width:min(820px,100%);max-height:calc(100vh - 40px);overflow:auto;border-radius:16px;background:var(--cs-surface);box-shadow:0 30px 80px rgba(15,23,42,.25)}
.cs-modal-head{display:flex;justify-content:space-between;align-items:flex-start;padding:18px 20px;border-bottom:1px solid #eef1f7}
.cs-modal-title{margin:0;font-size:16px}
.cs-modal-close{width:30px;height:30px;border:1px solid #dfe5ee;border-radius:10px;background:var(--cs-surface);cursor:pointer}
.cs-modal-body{padding:20px}
.cs-modal-footer{display:flex;justify-content:flex-end;gap:8px;padding:14px 20px;border-top:1px solid #eef1f7}
.cs-provider-hint{display:none;margin-top:8px;font-size:11.5px;color:#78716c;line-height:1.5}
.cs-custom-fields{display:none}
@media(max-width:1000px){.cs-email-grid{grid-template-columns:1fr}.cs-email-stats{grid-template-columns:repeat(2,1fr)}}
@media(max-width:650px){.cs-email-head{flex-direction:column}.cs-email-stats,.cs-email-form-grid,.cs-test-mail-row,.cs-mailbox-meta,.cs-msg-grid{grid-template-columns:1fr}.cs-msg-drawer{width:100%}}
.cs-more{position:relative;display:inline-block}
.cs-more summary{list-style:none;cursor:pointer;height:32px;padding:0 10px;border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface);color:var(--cs-text);font:600 12px inherit;display:inline-flex;align-items:center}
.cs-more summary::-webkit-details-marker{display:none}
.cs-more-menu{position:absolute;right:0;z-index:6;min-width:168px;margin-top:4px;padding:6px;background:var(--cs-surface);border:1px solid var(--cs-border);border-radius:8px;box-shadow:var(--cs-shadow-sm)}
.cs-more-menu .cs-email-btn{display:flex;width:100%;margin:2px 0}
.cs-act-filters{display:flex;flex-wrap:wrap;gap:8px;align-items:end;padding:12px 16px;border-bottom:1px solid var(--cs-border)}
.cs-act-filters label{display:flex;flex-direction:column;gap:4px;font-size:11px;font-weight:650;color:var(--cs-text-muted)}
.cs-act-filters input,.cs-act-filters select{height:32px;border:1px solid var(--cs-border);border-radius:6px;background:var(--cs-surface);color:var(--cs-text);padding:0 8px}
.cs-email-pager{display:flex;justify-content:space-between;gap:8px;align-items:center;padding:10px 16px;color:var(--cs-text-muted);font-size:12px}
</style>

<div class="cs-email-page"
     data-presets="<?= $presetsJson ?>"
     data-message-detail-url="<?= esc(site_url('customer-support/email/messages'), 'attr') ?>"
     data-can-process="<?= $canProcess ? '1' : '0' ?>"
     data-csrf-name="<?= esc(csrf_token(), 'attr') ?>"
     data-csrf-hash="<?= esc(csrf_hash(), 'attr') ?>"
     data-json-endpoint="<?= esc($csEmailAwait ? (string) $csJsonEndpoint : '', 'attr') ?>">
    <?php if (!empty($success)): ?><div class="cs-email-notice success"><?= esc($success) ?></div><?php endif; ?>
    <?php if (!empty($error)): ?><div class="cs-email-notice error"><?= esc($error) ?></div><?php endif; ?>
    <?php if (!empty($newMailCheck)): ?>
        <div class="cs-new-mail-panel <?= !empty($newMailCheck['has_new_mail']) ? 'has-mail' : 'no-mail' ?>">
            <h2 class="cs-new-mail-title"><?= esc(!empty($newMailCheck['title']) ? $newMailCheck['title'] : (!empty($newMailCheck['has_new_mail']) ? 'New mail detected' : 'No new mail detected')) ?></h2>
            <div class="cs-new-mail-meta">
                <div><span>Baseline UID</span><strong><?= (int) (isset($newMailCheck['baseline_uid']) ? $newMailCheck['baseline_uid'] : 0) ?></strong></div>
                <div><span>Current highest UID</span><strong><?= (int) (isset($newMailCheck['highest_uid']) ? $newMailCheck['highest_uid'] : 0) ?></strong></div>
                <div><span>New messages waiting</span><strong><?= (int) (isset($newMailCheck['new_message_count']) ? $newMailCheck['new_message_count'] : 0) ?></strong></div>
            </div>
            <p class="cs-new-mail-note">No messages were imported. Subjects, senders, and bodies were not read.</p>
        </div>
    <?php endif; ?>

    <?php $csEmailNav = 'overview'; include __DIR__ . '/../partials/email-subnav.php'; ?>
    <div class="cs-email-head" id="cs-email-addresses">
        <div>
            <h1 class="cs-email-title">Email</h1>
            <p class="cs-email-sub">Configure email channels, mailboxes and templates for Customer Support.</p>
        </div>
        <div class="cs-email-actions">
            <?php if ($canProcess): ?>
                <button class="cs-email-btn" type="button" onclick="document.getElementById('csTestModal').classList.add('open')">Send Test Email</button>
            <?php endif; ?>
            <?php if ($canManage && ($csEmailAwait || ($ready && $credentialEncryptionReady))): ?>
                <button class="cs-email-btn primary" type="button" id="csEmAdd" onclick="csOpenConnect()" <?= $csEmailAwait ? 'hidden' : '' ?>>+ Add Email Address</button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($csEmailAwait): ?>
        <div id="csEmReadyNote"></div>
    <?php elseif (!$ready): ?>
        <div class="cs-email-warning"><strong>Email tables are not ready.</strong> Install Build 11 / Build 26 Customer Support email migrations.</div>
    <?php elseif (!$credentialEncryptionReady): ?>
        <div class="cs-email-warning"><strong>Credential encryption unavailable.</strong> OpenSSL AES-256-GCM is required to store mailbox passwords securely.</div>
    <?php endif; ?>

    <?php if ($ready && !$imapAvailable): ?>
        <div class="cs-email-warning"><strong>Inbound polling unavailable:</strong> PHP IMAP is not installed. Outbound SMTP can still work.</div>
    <?php endif; ?>

    <?php
    $teamNames = array();
    foreach ($emailTeams as $teamRow) {
        $teamId = isset($teamRow['id']) ? (int) $teamRow['id'] : 0;
        if ($teamId > 0) {
            $teamNames[$teamId] = isset($teamRow['name']) ? (string) $teamRow['name'] : ('Team #' . $teamId);
        }
    }
    $smtpMailbox = $defaultMailbox;
    $smtpHost = $smtpMailbox && !empty($smtpMailbox['smtp_host']) ? (string) $smtpMailbox['smtp_host'] : '';
    $imapHost = $smtpMailbox && !empty($smtpMailbox['imap_host']) ? (string) $smtpMailbox['imap_host'] : '';
    $emailWorker = isset($emailWorker) && is_array($emailWorker) ? $emailWorker : array('status' => 'Unknown');
    $workerState = isset($emailWorker['status']) ? (string) $emailWorker['status'] : 'Unknown';
    ?>
    <div class="cs-email-kpis">
        <article class="cs-email-kpi">
            <span class="cs-email-kpi-icon green" title="Active mailboxes"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>
            <div class="cs-email-kpi-copy"><span>Email Addresses</span><strong id="csEmKpiMailboxes"><?= $csEmailMark !== null ? $csEmailMark : (int) $stats['mailboxes'] ?></strong><em>Active mailboxes for this brand</em></div>
        </article>
        <article class="cs-email-kpi">
            <span class="cs-email-kpi-icon purple" title="Incoming mail"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21.2 8.4 12 13 2.8 8.4"/><path d="M2 8.5V18a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8.5"/><path d="M22 8.5 12 2 2 8.5"/></svg></span>
            <div class="cs-email-kpi-copy"><span>Incoming Emails</span><strong id="csEmKpiIn"><?= $csEmailMark !== null ? $csEmailMark : (int) $stats['inbound_7d'] ?></strong><em>Messages recorded in the last 7 days</em></div>
        </article>
        <article class="cs-email-kpi">
            <span class="cs-email-kpi-icon blue" title="Outgoing mail"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg></span>
            <div class="cs-email-kpi-copy"><span>Outgoing Emails</span><strong id="csEmKpiOut"><?= $csEmailMark !== null ? $csEmailMark : (int) $stats['outbound_7d'] ?></strong><em>Outbound messages recorded in the last 7 days</em></div>
        </article>
        <article class="cs-email-kpi">
            <span class="cs-email-kpi-icon green" title="SMTP accepted divided by SMTP accepted plus failed. Queued messages are excluded. This is not inbox delivery."><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>
            <div class="cs-email-kpi-copy"><span>Delivery Success</span><strong id="csEmKpiSuccess"><?= $csEmailMark !== null ? $csEmailMark : ($stats['delivery_success'] === null ? 'No data yet' : esc($stats['delivery_success'] . '%')) ?></strong><em title="SMTP acceptance only: Sent / (Sent + Failed) for the last 7 days. Queued messages are excluded.">SMTP acceptance, last 7 days. Queued mail is excluded.</em></div>
        </article>
    </div>

    <section class="cs-email-card">
        <div class="cs-email-card-head">
            <div class="cs-email-head-main">
                <span class="cs-panel-icon green"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>
                <div class="cs-email-card-copy">
                    <h2 class="cs-email-card-title">Email Addresses</h2>
                    <div class="cs-email-card-sub">Mailboxes configured for this brand</div>
                </div>
            </div>
        </div>
        <?php if ($csEmailAwait): ?>
            <div class="cs-email-table-wrap" id="csEmMailboxWrap">
                <table class="cs-email-table">
                    <thead><tr><th>Email Address</th><th>Name / Description</th><th>Assigned Team</th><th>Status</th><th>Last Checked</th><th>Actions</th></tr></thead>
                    <tbody id="csEmMailboxRows"><tr><td colspan="6">Loading email addresses...</td></tr></tbody>
                </table>
            </div>
        <?php elseif (empty($mailboxes)): ?>
            <div class="cs-email-empty">
                <strong>No support email address configured</strong><br>
                Add an email address to start receiving and sending customer support emails.
                <?php if ($canManage && $ready && $credentialEncryptionReady): ?>
                    <div style="margin-top:10px"><button class="cs-email-btn primary" type="button" onclick="csOpenConnect()">+ Add Email Address</button></div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="cs-email-table-wrap">
                <table class="cs-email-table">
                    <thead><tr><th>Email Address</th><th>Name / Description</th><th>Assigned Team</th><th>Status</th><th>Last Checked</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($mailboxes as $mailbox): ?>
                        <?php
                        $mid = (int) $mailbox['id'];
                        $isActive = !isset($mailbox['status']) || $mailbox['status'] === 'Active';
                        $baselineOk = !empty($mailbox['baseline_initialized']);
                        $teamId = isset($mailbox['default_team_id']) ? (int) $mailbox['default_team_id'] : 0;
                        $teamLabel = $teamId > 0 && isset($teamNames[$teamId]) ? $teamNames[$teamId] : 'Not assigned';
                        ?>
                        <tr>
                            <td><?= esc(isset($mailbox['email_address']) ? $mailbox['email_address'] : '') ?><?php if (!empty($mailbox['is_default'])): ?> <span class="cs-badge blue">Default</span><?php endif; ?></td>
                            <td><?= esc(isset($mailbox['display_name']) && $mailbox['display_name'] !== '' ? $mailbox['display_name'] : (isset($mailbox['name']) ? $mailbox['name'] : '')) ?></td>
                            <td><?= esc($teamLabel) ?></td>
                            <td><span class="cs-badge <?= $isActive ? 'ok' : 'warn' ?>"><?= $isActive ? 'Active' : 'Paused' ?></span></td>
                            <td><?php
                                $lastChecked = !empty($mailbox['last_polled_at']) ? (string) $mailbox['last_polled_at'] : '';
                                if (!$isActive) {
                                    echo 'Paused';
                                } elseif ($lastChecked === '') {
                                    echo 'Not synced';
                                } else {
                                    echo esc($lastChecked);
                                    if (strtotime($lastChecked) < strtotime('-3 days')) {
                                        echo ' <span class="cs-badge warn">Stale</span>';
                                    }
                                }
                            ?></td>
                            <td>
                                <div class="cs-mailbox-actions">
                                    <?php if ($canManage): ?>
                                        <button class="cs-email-btn" type="button" onclick='csOpenManage(<?= json_encode($mailbox, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'>Edit</button>
                                        <form method="post" action="<?= site_url('customer-support/email/mailboxes/' . $mid . '/test') ?>"><?= csrf_field() ?><button class="cs-email-btn" type="submit">Test</button></form>
                                        <details class="cs-more">
                                            <summary aria-label="More mailbox actions"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="6" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="18" cy="12" r="1"/></svg></summary>
                                            <div class="cs-more-menu">
                                                <?php if (empty($mailbox['is_default']) && $isActive): ?>
                                                    <form method="post" action="<?= site_url('customer-support/email/mailboxes/' . $mid . '/default') ?>"><?= csrf_field() ?><button class="cs-email-btn" type="submit">Set as Default</button></form>
                                                <?php endif; ?>
                                                <button class="cs-email-btn" type="button" onclick="csOpenSettings(<?= $mid ?>)">Routing</button>
                                                <?php if ($isActive): ?>
                                                    <form method="post" action="<?= site_url('customer-support/email/mailboxes/' . $mid . '/deactivate') ?>" onsubmit="return confirm('Pause this mailbox? Email history is kept.');"><?= csrf_field() ?><button class="cs-email-btn" type="submit">Pause</button></form>
                                                <?php else: ?>
                                                    <form method="post" action="<?= site_url('customer-support/email/mailboxes/' . $mid . '/activate') ?>"><?= csrf_field() ?><button class="cs-email-btn" type="submit">Activate</button></form>
                                                <?php endif; ?>
                                                <?php if (!$baselineOk): ?>
                                                    <button class="cs-email-btn warn" type="button" onclick="csOpenBaseline(<?= $mid ?>, '<?= esc(isset($mailbox['email_address']) ? $mailbox['email_address'] : '', 'js') ?>')">Inbox Baseline</button>
                                                <?php endif; ?>
                                                <?php if ($canProcess && $isActive): ?>
                                                    <form method="post" action="<?= site_url('customer-support/email/mailboxes/' . $mid . '/fetch') ?>"><?= csrf_field() ?><button class="cs-email-btn" type="submit" <?= (!$imapAvailable || !$baselineOk) ? 'disabled' : '' ?>>Fetch Now</button></form>
                                                <?php endif; ?>
                                            </div>
                                        </details>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <div class="cs-email-split">
        <section class="cs-email-card">
            <div class="cs-email-card-head">
                <div class="cs-email-head-main"><span class="cs-panel-icon orange"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="6" rx="1"/><rect x="3" y="14" width="18" height="6" rx="1"/><path d="M7 7h.01M7 17h.01"/></svg></span><div class="cs-email-card-copy"><h2 class="cs-email-card-title">Outgoing Email / SMTP</h2><div class="cs-email-card-sub" id="csEmSmtpSub"><?= $csEmailAwait ? 'Loading mailbox...' : ($smtpMailbox ? esc(isset($smtpMailbox['email_address']) ? $smtpMailbox['email_address'] : '') : 'No default mailbox') ?></div></div></div>
                <?php if ($canManage && ($csEmailAwait || $defaultMailboxId > 0)): ?>
                    <form method="post" id="csEmSmtpTest" action="<?= $defaultMailboxId > 0 ? site_url('customer-support/email/mailboxes/' . $defaultMailboxId . '/test') : '#' ?>"><?= csrf_field() ?><button class="cs-email-btn" type="submit" <?= $csEmailAwait ? 'disabled' : '' ?>>Test SMTP Connection</button></form>
                <?php endif; ?>
            </div>
            <div class="cs-email-card-body">
                <?php if ($csEmailAwait): ?>
                    <p class="cs-email-empty" id="csEmSmtpBody">Loading outgoing email settings...</p>
                <?php elseif (!$smtpMailbox || $smtpHost === ''): ?>
                    <p class="cs-email-empty">Not Configured. Add a mailbox to set the outgoing server.</p>
                <?php else: ?>
                    <div class="cs-email-kv">
                        <span>SMTP Server</span><strong><?= esc($smtpHost) ?></strong>
                        <span>Port / Encryption</span><strong><?= esc((isset($smtpMailbox['smtp_port']) ? $smtpMailbox['smtp_port'] : '') . ' / ' . (isset($smtpMailbox['smtp_encryption']) ? $smtpMailbox['smtp_encryption'] : '')) ?></strong>
                        <span>Authentication</span><strong><?= !empty($smtpMailbox['credential_configured']) ? 'Stored credential' : 'Not configured' ?></strong>
                        <span>From Address</span><strong><?= esc((isset($smtpMailbox['display_name']) ? $smtpMailbox['display_name'] : '') . ' <' . (isset($smtpMailbox['email_address']) ? $smtpMailbox['email_address'] : '') . '>') ?></strong>
                        <span>Reply-To</span><strong><?= esc(isset($smtpMailbox['email_address']) ? $smtpMailbox['email_address'] : 'Not configured') ?></strong>
                        <span>Connection Status</span><strong>Not Tested</strong>
                        <span>Last Tested</span><strong>Not recorded</strong>
                    </div>
                    <?php if ($canManage): ?><p style="margin:12px 0 0"><button class="cs-email-btn" type="button" onclick='csOpenManage(<?= json_encode($smtpMailbox, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'>Edit Settings</button></p><?php endif; ?>
                <?php endif; ?>
            </div>
        </section>
        <section class="cs-email-card">
            <div class="cs-email-card-head"><div class="cs-email-head-main"><span class="cs-panel-icon blue"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="2"/><circle cx="18" cy="12" r="2"/><circle cx="6" cy="18" r="2"/><path d="M8 6h4a4 4 0 0 1 4 4v0M8 18h4a4 4 0 0 0 4-4"/></svg></span><div class="cs-email-card-copy"><h2 class="cs-email-card-title">Email Routing</h2><div class="cs-email-card-sub">Mailbox assignment for this brand</div></div></div></div>
            <div class="cs-email-table-wrap">
                <table class="cs-email-table" style="min-width:0">
                    <thead><tr><th>Mailbox</th><th>Destination</th><th>Assigned Team</th><th>Status</th></tr></thead>
                    <tbody id="csEmRouteRows">
                    <?php if ($csEmailAwait): ?>
                        <tr><td colspan="4">Loading routing...</td></tr>
                    <?php elseif (empty($mailboxes)): ?>
                        <tr><td colspan="4">No routing is configured.</td></tr>
                    <?php else: foreach ($mailboxes as $mailbox): ?>
                        <?php
                        $teamId = isset($mailbox['default_team_id']) ? (int) $mailbox['default_team_id'] : 0;
                        $rule = isset($mailbox['assignment_rule']) ? (string) $mailbox['assignment_rule'] : 'least_open';
                        ?>
                        <tr>
                            <td><?= esc(isset($mailbox['email_address']) ? $mailbox['email_address'] : '') ?></td>
                            <td><?= $teamId > 0 ? 'Mailbox default team' : 'No mailbox team' ?><?php if (!empty($mailbox['default_priority'])): ?> · <?= esc($mailbox['default_priority']) ?><?php endif; ?></td>
                            <td><?= esc($teamId > 0 && isset($teamNames[$teamId]) ? $teamNames[$teamId] : 'Not assigned') ?></td>
                            <td><?= (!isset($mailbox['status']) || $mailbox['status'] === 'Active') ? 'Active' : 'Paused' ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="cs-email-triple">
        <section class="cs-email-card">
            <div class="cs-email-card-head"><div class="cs-email-head-main"><span class="cs-panel-icon purple"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M8 13h8M8 17h5"/></svg></span><div class="cs-email-card-copy"><h2 class="cs-email-card-title">Email Templates</h2><div class="cs-email-card-sub">Supported acknowledgement templates</div></div></div></div>
            <div class="cs-email-card-body">
                <div id="csEmAckList">
                <?php if ($csEmailAwait): ?>
                    <p class="cs-email-empty">Loading acknowledgement templates...</p>
                <?php elseif (empty($mailboxes)): ?>
                    <p class="cs-email-empty">Add a mailbox before editing templates.</p>
                <?php else: foreach ($mailboxes as $mailbox): ?>
                    <div style="display:flex;justify-content:space-between;gap:8px;align-items:center;padding:8px 0;border-bottom:1px solid var(--cs-border)">
                        <div>
                            <strong>New Ticket Acknowledgement</strong>
                            <div class="cs-email-card-sub"><?= esc(isset($mailbox['email_address']) ? $mailbox['email_address'] : '') ?></div>
                        </div>
                        <?php if ($canManage): ?><button class="cs-email-btn" type="button" onclick="csOpenSettings(<?= (int) $mailbox['id'] ?>)">Edit</button><?php endif; ?>
                    </div>
                <?php endforeach; endif; ?>
                </div>
                <p class="cs-email-card-sub" style="margin-top:10px">Agent reply and resolved-ticket templates are not separate editors. Replies use the ticket conversation.</p>
            </div>
        </section>
        <section class="cs-email-card">
            <div class="cs-email-card-head"><div class="cs-email-head-main"><span class="cs-panel-icon blue"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l2-6 4 12 2-6h6"/></svg></span><div class="cs-email-card-copy"><h2 class="cs-email-card-title">Connection &amp; Diagnostics</h2><div class="cs-email-card-sub">Tests run only when you request them</div></div></div></div>
            <div class="cs-email-card-body">
                <div class="cs-email-kv">
                    <span>IMAP</span><strong><?= $imapHost === '' ? 'Not Configured' : 'Not Tested' ?></strong>
                    <span>SMTP</span><strong><?= $smtpHost === '' ? 'Not Configured' : 'Not Tested' ?></strong>
                    <span>Email Processing</span><strong><?= esc($workerState) ?></strong>
                    <span>Last incoming sync</span><strong><?= $smtpMailbox && !empty($smtpMailbox['last_polled_at']) ? esc($smtpMailbox['last_polled_at']) : 'Never' ?><?php if ($smtpMailbox && !empty($smtpMailbox['last_polled_at']) && strtotime($smtpMailbox['last_polled_at']) < strtotime('-3 days')): ?> · Stale<?php endif; ?></strong>
                </div>
                <?php if ($canManage && $defaultMailboxId > 0): ?>
                    <form method="post" action="<?= site_url('customer-support/email/mailboxes/' . $defaultMailboxId . '/test') ?>" style="margin-top:12px"><?= csrf_field() ?><button class="cs-email-btn" type="submit">Test IMAP and SMTP</button></form>
                <?php endif; ?>
                <p class="cs-email-card-sub" style="margin-top:8px">A green success state is not shown until a test succeeds in this session. Opening this page does not connect to the mail servers.</p>
            </div>
        </section>
        <section class="cs-email-card">
            <div class="cs-email-card-head"><div class="cs-email-head-main"><span class="cs-panel-icon rose"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg></span><div class="cs-email-card-copy"><h2 class="cs-email-card-title">Email Delivery Monitoring</h2><div class="cs-email-card-sub">Last 7 days, this brand</div></div></div></div>
            <div class="cs-email-card-body">
                <div class="cs-email-kv">
                    <span>Recorded outbound</span><strong id="csEmOut7"><?= $csEmailMark !== null ? $csEmailMark : (int) $stats['outbound_7d'] ?></strong>
                    <span>Sent</span><strong id="csEmSent"><?= $csEmailMark !== null ? $csEmailMark : (int) $stats['outbound_sent_7d'] ?></strong>
                    <span>Failed</span><strong id="csEmFailed"><?= $csEmailMark !== null ? $csEmailMark : (int) $stats['outbound_failed_7d'] ?></strong>
                    <span>Pending</span><strong id="csEmPending"><?= $csEmailMark !== null ? $csEmailMark : (int) $stats['outbound_pending_7d'] ?></strong>
                    <span>Success</span><strong id="csEmRate"><?= $csEmailMark !== null ? $csEmailMark : ($stats['delivery_success'] === null ? 'No data yet' : esc($stats['delivery_success'] . '%')) ?></strong>
                </div>
                <p style="margin:12px 0 0"><a class="cs-email-btn" href="<?= esc(site_url('customer-support/email?status=Queued')) ?>">Review queued messages</a></p>
                <?php if ((int) $stats['queued_unattempted'] > 0): ?>
                    <p class="cs-email-warning">Queued mail is waiting and has not been sent by opening this page. <?= (int) $stats['queued_unattempted'] ?> outbound message<?= (int) $stats['queued_unattempted'] === 1 ? '' : 's' ?> still have zero send attempts<?php if ($stats['queued_oldest'] !== ''): ?>, oldest <?= esc($stats['queued_oldest']) ?><?php endif; ?>. The email worker must run before they are delivered. They were not retried automatically.</p>
                <?php endif; ?>
                <p class="cs-email-card-sub" style="margin-top:8px" title="SMTP acceptance only. Queued and pending messages are excluded from the percentage.">Sent means the SMTP server accepted the message. A final recipient receipt is not stored.</p>
            </div>
        </section>
    </div>

    <?php if ($canProcess): ?>
        <div class="cs-modal" id="csTestModal">
            <div class="cs-modal-box">
            <div class="cs-modal-head">
                <div>
                    <h2 class="cs-modal-title">Send Test Email</h2>
                    <div class="cs-email-card-sub">Uses the selected brand mailbox. Does not create a ticket.</div>
                </div>
                <button class="cs-modal-close" type="button" onclick="document.getElementById('csTestModal').classList.remove('open')">x</button>
            </div>
            <div class="cs-modal-body">
                <form method="post" action="<?= site_url('customer-support/email/test-send') ?>">
                    <?= csrf_field() ?>
                    <div class="cs-test-mail-stack">
                        <div class="cs-field">
                            <label>From Support Mailbox</label>
                            <select name="mailbox_id" <?= !$canSendTest ? 'disabled' : '' ?>>
                                <?php foreach ($mailboxes as $mailbox): if (isset($mailbox['status']) && $mailbox['status'] !== 'Active') continue; ?>
                                    <option value="<?= (int) $mailbox['id'] ?>" <?= $defaultMailboxId === (int) $mailbox['id'] ? 'selected' : '' ?>>
                                        <?= esc((isset($mailbox['display_name']) ? $mailbox['display_name'] : 'Support') . '  |  ' . (isset($mailbox['email_address']) ? $mailbox['email_address'] : '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if (!empty($testRecipients)): ?>
                            <div class="cs-field">
                                <label>Optional helper recipient</label>
                                <select id="csRecipientHelper" name="recipient_email">
                                    <option value=""> -  Type an email below  - </option>
                                    <?php foreach ($testRecipients as $recipient): ?>
                                        <option value="<?= esc($recipient['email']) ?>"><?= esc(isset($recipient['label']) ? $recipient['label'] : $recipient['email']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        <div class="cs-test-mail-row">
                            <div class="cs-field">
                                <label>To Email</label>
                                <input type="email" id="csTestToEmail" name="to_email" value="<?= esc($testToEmail) ?>" required <?= !$canSendTest ? 'disabled' : '' ?>>
                            </div>
                            <div class="cs-field">
                                <label>Subject</label>
                                <input type="text" name="subject" value="<?= esc($testSubject !== '' ? $testSubject : 'E-Factor Support SMTP Test') ?>" <?= !$canSendTest ? 'disabled' : '' ?>>
                            </div>
                        </div>
                        <button class="cs-email-btn primary" type="submit" <?= !$canSendTest ? 'disabled' : '' ?>>Send Test Email</button>
                    </div>
                    <div class="cs-test-note"><strong>Safe test:</strong> one outbound SMTP message only.</div>
                </form>
            </div>
            </div>
        </div>
    <?php endif; ?>

    <?php
    $activity = isset($emailActivity) && is_array($emailActivity) ? $emailActivity : array('filters' => array(), 'page' => 1, 'pages' => 1, 'total' => count($emailMessages), 'per_page' => 25);
    $actFilters = isset($activity['filters']) && is_array($activity['filters']) ? $activity['filters'] : array();
    $actQuery = function ($overrides) use ($actFilters, $activity) {
        $query = array_merge($actFilters, array('per_page' => isset($activity['per_page']) ? $activity['per_page'] : 25), $overrides);
        return site_url('customer-support/email?' . http_build_query($query));
    };
    ?>
    <section class="cs-email-card cs-section-space" id="cs-email-activity">
        <div class="cs-email-card-head"><div><h2 class="cs-email-card-title">Email Activity</h2><div class="cs-email-card-sub">Inbound processing and outbound delivery log. Click a row to inspect the message.</div></div></div>
        <form class="cs-act-filters" method="get" action="<?= esc(site_url('customer-support/email')) ?>">
            <label>Search<input type="search" name="q" value="<?= esc(isset($actFilters['q']) ? $actFilters['q'] : '', 'attr') ?>" placeholder="Ticket, subject, email"></label>
            <label>Mailbox
                <select name="mailbox_id">
                    <option value="">All</option>
                    <?php foreach ($mailboxes as $mailbox): ?>
                        <option value="<?= (int) $mailbox['id'] ?>"<?= (isset($actFilters['mailbox_id']) && (int) $actFilters['mailbox_id'] === (int) $mailbox['id']) ? ' selected' : '' ?>><?= esc(isset($mailbox['email_address']) ? $mailbox['email_address'] : '') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Direction
                <select name="direction">
                    <option value="">All</option>
                    <option value="Inbound"<?= (isset($actFilters['direction']) && $actFilters['direction'] === 'Inbound') ? ' selected' : '' ?>>Incoming</option>
                    <option value="Outbound"<?= (isset($actFilters['direction']) && $actFilters['direction'] === 'Outbound') ? ' selected' : '' ?>>Outgoing</option>
                </select>
            </label>
            <label>Status
                <select name="status">
                    <option value="">All</option>
                    <?php foreach (array('Processed', 'Sent', 'Failed', 'Queued', 'Retry', 'Processing') as $statusName): ?>
                        <option value="<?= esc($statusName, 'attr') ?>"<?= (isset($actFilters['status']) && $actFilters['status'] === $statusName) ? ' selected' : '' ?>><?= esc($statusName) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>From<input type="date" name="from" value="<?= esc(isset($actFilters['from']) ? $actFilters['from'] : '', 'attr') ?>"></label>
            <label>To<input type="date" name="to" value="<?= esc(isset($actFilters['to']) ? $actFilters['to'] : '', 'attr') ?>"></label>
            <label>Rows
                <select name="per_page">
                    <?php foreach (array(10, 25, 50, 100) as $size): ?>
                        <option value="<?= $size ?>"<?= (isset($activity['per_page']) && (int) $activity['per_page'] === $size) ? ' selected' : '' ?>><?= $size ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="cs-email-btn" type="submit">Apply</button>
            <a class="cs-email-btn" href="<?= esc(site_url('customer-support/email')) ?>">Reset</a>
        </form>
        <?php if ($csEmailAwait): ?>
            <div id="csEmActivity"><div class="cs-email-empty">Loading email activity...</div></div>
        <?php elseif (!empty($emailMessages)): ?>
            <div class="cs-email-table-wrap"><table class="cs-email-table" data-cs-module="email"><thead><tr><th data-cs-col="direction">Direction</th><th data-cs-col="ticket">Ticket</th><th data-cs-col="parties">From / To</th><th data-cs-col="subject">Subject</th><th data-cs-col="status">Status</th><th data-cs-col="time">Time</th></tr></thead><tbody>
            <?php foreach ($emailMessages as $row): ?>
                <?php $messageId = isset($row['id']) ? (int) $row['id'] : 0; ?>
                <tr class="cs-email-row" tabindex="0" role="button" data-message-id="<?= $messageId ?>" aria-label="View email activity details">
                    <td><span class="cs-badge <?= isset($row['direction']) && $row['direction'] === 'Inbound' ? 'blue' : 'ok' ?>"><?= esc(isset($row['direction']) ? $row['direction'] : '') ?></span></td>
                    <td><?php if (!empty($row['ticket_number'])): ?><a class="cs-email-ticket" href="<?= site_url('customer-support/tickets/' . rawurlencode($row['ticket_number'])) ?>" onclick="event.stopPropagation()"><?= esc($row['ticket_number']) ?></a><?php else: ?> - <?php endif; ?></td>
                    <td><?= esc(isset($row['direction']) && $row['direction'] === 'Inbound' ? (isset($row['from_email']) ? $row['from_email'] : '') : (isset($row['to_email']) ? $row['to_email'] : '')) ?></td>
                    <td class="cs-email-subject"><?= esc(isset($row['subject']) ? $row['subject'] : '') ?></td>
                    <td><span class="cs-badge <?= isset($row['status']) && in_array($row['status'], array('Processed','Sent'), true) ? 'ok' : (isset($row['status']) && $row['status'] === 'Failed' ? 'warn' : '') ?>"><?= esc(isset($row['status']) ? $row['status'] : '') ?></span></td>
                    <td><?= esc(isset($row['created_at']) ? $row['created_at'] : '') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php else: ?><div class="cs-email-empty">No email activity yet.</div><?php endif; ?>
        <div class="cs-email-pager">
            <span id="csEmPager"><?= $csEmailAwait ? '...' : ((int) $activity['total'] . ' records | page ' . (int) $activity['page'] . ' of ' . (int) $activity['pages']) ?></span>
            <span>
                <?php if ((int) $activity['page'] > 1): ?><a class="cs-email-btn" href="<?= esc($actQuery(array('page' => (int) $activity['page'] - 1))) ?>">Previous</a><?php endif; ?>
                <?php if ((int) $activity['page'] < (int) $activity['pages']): ?><a class="cs-email-btn" href="<?= esc($actQuery(array('page' => (int) $activity['page'] + 1))) ?>">Next</a><?php endif; ?>
            </span>
        </div>
    </section>
</div>

<div class="cs-msg-drawer-backdrop" id="csMsgDrawerBackdrop" hidden></div>
<aside class="cs-msg-drawer" id="csMsgDrawer" aria-hidden="true" hidden>
    <div class="cs-msg-drawer-head">
        <div>
            <h2 class="cs-msg-drawer-title">Email Details</h2>
            <div class="cs-msg-drawer-sub" id="csMsgDrawerSub">Select an activity row to inspect the message.</div>
        </div>
        <button class="cs-modal-close" type="button" id="csMsgDrawerClose" aria-label="Close email details">x</button>
    </div>
    <div class="cs-msg-drawer-body" id="csMsgDrawerBody">
        <div class="cs-msg-loading">Loading message - ?</div>
    </div>
</aside>

<div class="cs-modal" id="csMsgSendConfirmModal">
    <div class="cs-msg-confirm-box">
        <div class="cs-modal-head">
            <div>
                <h2 class="cs-modal-title" id="csMsgSendConfirmTitle">Send this email now?</h2>
                <div class="cs-email-card-sub">Only this selected message will be sent. The outbound queue will not be processed.</div>
            </div>
            <button class="cs-modal-close" type="button" id="csMsgSendConfirmClose" aria-label="Cancel send">x</button>
        </div>
        <div class="cs-modal-body">
            <ul class="cs-msg-confirm-meta">
                <li><strong>To:</strong> <span id="csMsgSendConfirmTo"> - </span></li>
                <li id="csMsgSendConfirmTicketRow"><strong>Ticket:</strong> <span id="csMsgSendConfirmTicket"> - </span></li>
                <li><strong>Subject:</strong> <span id="csMsgSendConfirmSubject"> - </span></li>
            </ul>
        </div>
        <div class="cs-modal-footer">
            <button type="button" class="cs-email-btn" id="csMsgSendConfirmCancel">Cancel</button>
            <button type="button" class="cs-email-btn primary" id="csMsgSendConfirmSubmit">Send Now</button>
        </div>
    </div>
</div>

<?php if ($canManage && ($ready || $csEmailAwait)): ?>
<div class="cs-modal" id="csConnectModal">
    <div class="cs-modal-box">
        <div class="cs-modal-head">
            <div><h2 class="cs-modal-title" id="csConnectTitle">Connect Support Mailbox</h2><div class="cs-email-card-sub">Brand-scoped SMTP/IMAP identity. Passwords are encrypted and never shown again.</div></div>
            <button class="cs-modal-close" type="button" onclick="csCloseConnect()">x</button>
        </div>
        <form method="post" id="csConnectForm" action="<?= site_url('customer-support/email/mailboxes/connect') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="replace_credential" id="csReplaceCredential" value="1">
            <div class="cs-modal-body"><div class="cs-email-form-grid">
                <div class="cs-field"><label>Display Name</label><input name="display_name" id="csDisplayName" required placeholder="ABC Company Support"></div>
                <div class="cs-field"><label>Support / Sender Email</label><input type="email" name="email_address" id="csEmailAddress" required placeholder="support@abccompany.com"></div>
                <div class="cs-field"><label>Provider</label>
                    <select name="provider" id="csProvider">
                        <option value="gmail">Gmail</option>
                        <option value="microsoft365">Microsoft 365</option>
                        <option value="custom">Custom SMTP / IMAP</option>
                    </select>
                    <div class="cs-provider-hint" id="csGmailHint">Use a Google App Password. Do not use the normal Gmail login password.</div>
                    <div class="cs-provider-hint" id="csMsHint">Microsoft 365 may require OAuth in many tenants. App-password / basic auth only works when your tenant still allows it.</div>
                </div>
                <div class="cs-field"><label>Mailbox Name</label><input name="name" id="csMailboxName" placeholder="Primary Support"></div>
                <div class="cs-field full"><div class="cs-checks">
                    <label class="cs-check"><input type="checkbox" name="inbound_enabled" id="csInbound" value="1" checked> Inbound Email</label>
                    <label class="cs-check"><input type="checkbox" name="outbound_enabled" id="csOutbound" value="1" checked> Outbound Email</label>
                    <label class="cs-check"><input type="checkbox" name="send_acknowledgement" id="csAck" value="1" checked> Acknowledgement</label>
                    <label class="cs-check"><input type="checkbox" name="is_default" id="csDefault" value="1" checked> Default for this brand</label>
                </div></div>
                <div class="cs-custom-fields" id="csCustomFields">
                    <div class="cs-field"><label>SMTP Host</label><input name="smtp_host" id="csSmtpHost"></div>
                    <div class="cs-field"><label>SMTP Port</label><input name="smtp_port" id="csSmtpPort" value="587"></div>
                    <div class="cs-field"><label>SMTP Encryption</label><select name="smtp_encryption" id="csSmtpEnc"><option value="tls">tls</option><option value="ssl">ssl</option><option value="none">none</option></select></div>
                    <div class="cs-field"><label>SMTP Username</label><input name="smtp_username" id="csSmtpUser"></div>
                    <div class="cs-field"><label>IMAP Host</label><input name="imap_host" id="csImapHost"></div>
                    <div class="cs-field"><label>IMAP Port</label><input name="imap_port" id="csImapPort" value="993"></div>
                    <div class="cs-field"><label>IMAP Encryption</label><select name="imap_encryption" id="csImapEnc"><option value="ssl">ssl</option><option value="tls">tls</option><option value="none">none</option></select></div>
                    <div class="cs-field"><label>IMAP Username</label><input name="imap_username" id="csImapUser"></div>
                    <div class="cs-field full"><label>IMAP Folder</label><input name="imap_folder" id="csImapFolder" value="INBOX"></div>
                </div>
                <div class="cs-field full" id="csCredentialConfigured" style="display:none"><div class="cs-secret-note"><strong>Credential configured  - </strong> Existing secret is kept unless you replace it below.</div></div>
                <div class="cs-field full"><label id="csPasswordLabel">App Password / Mail Password</label><input type="password" name="mail_password" id="csMailPassword" autocomplete="new-password" placeholder="Leave blank to keep the saved secret" title="Passwords are encrypted with AES-256-GCM and are not shown again. Leave this blank to keep the current secret."></div>
                <div class="cs-field full"><div class="cs-checks"><label class="cs-check"><input type="checkbox" name="same_credential" id="csSameCred" value="1" checked> Use same credential for SMTP and IMAP</label></div></div>
                <div class="cs-secret-note">Passwords are encrypted with AES-256-GCM and never returned to the browser, logs, or email activity rows.</div>
            </div></div>
            <div class="cs-modal-footer">
                <button type="button" class="cs-email-btn" onclick="csCloseConnect()">Cancel</button>
                <button type="submit" class="cs-email-btn primary">Save Mailbox</button>
            </div>
        </form>
    </div>
</div>

<div class="cs-modal" id="csBaselineModal">
    <div class="cs-modal-box" style="width:min(560px,100%)">
        <div class="cs-modal-head">
            <div><h2 class="cs-modal-title">Initialize Inbox Baseline</h2></div>
            <button class="cs-modal-close" type="button" onclick="csCloseBaseline()">x</button>
        </div>
        <form method="post" id="csBaselineForm" action="#">
            <?= csrf_field() ?>
            <div class="cs-modal-body">
                <div class="cs-email-warning" style="margin:0">
                    <strong>Initialize Inbox Baseline</strong> will mark all messages currently in <span id="csBaselineEmail"></span> as existing history. They will not be imported into Customer Support. Only messages arriving after this point will be processed.
                </div>
            </div>
            <div class="cs-modal-footer">
                <button type="button" class="cs-email-btn" onclick="csCloseBaseline()">Cancel</button>
                <button type="submit" class="cs-email-btn primary">Initialize Baseline</button>
            </div>
        </form>
    </div>
</div>

<?php foreach ($mailboxes as $mailbox): $mid = (int) $mailbox['id']; ?>
<div class="cs-modal" id="csMailboxModal<?= $mid ?>">
    <div class="cs-modal-box">
        <div class="cs-modal-head">
            <div><h2 class="cs-modal-title">Routing &amp; Acknowledgement</h2><div class="cs-email-card-sub"><?= esc(isset($mailbox['email_address']) ? $mailbox['email_address'] : '') ?></div></div>
            <button class="cs-modal-close" type="button" onclick="csCloseSettings(<?= $mid ?>)">x</button>
        </div>
        <form method="post" action="<?= site_url('customer-support/email/mailboxes/' . $mid . '/save') ?>">
            <?= csrf_field() ?>
            <div class="cs-modal-body"><div class="cs-email-form-grid">
                <div class="cs-field"><label>Default Product</label><select name="default_product_id"><option value="">Select product</option><?php foreach ($emailProducts as $p): $pid=(int)$p['id']; ?><option value="<?= $pid ?>" <?= isset($mailbox['default_product_id']) && (int)$mailbox['default_product_id']===$pid ? 'selected' : '' ?>><?= esc(isset($p['product_name']) ? $p['product_name'] : (isset($p['name']) ? $p['name'] : 'Product')) ?></option><?php endforeach; ?></select></div>
                <div class="cs-field"><label>Default Team</label><select name="default_team_id"><option value="">Leave unassigned</option><?php foreach ($emailTeams as $t): $tid=(int)$t['id']; ?><option value="<?= $tid ?>" <?= isset($mailbox['default_team_id']) && (int)$mailbox['default_team_id']===$tid ? 'selected' : '' ?>><?= esc(isset($t['name']) ? $t['name'] : 'Team') ?></option><?php endforeach; ?></select></div>
                <div class="cs-field"><label>Default Priority</label><select name="default_priority"><?php foreach (array('Medium','High','Critical','Low') as $priority): ?><option <?= isset($mailbox['default_priority']) && $mailbox['default_priority']===$priority ? 'selected' : '' ?>><?= esc($priority) ?></option><?php endforeach; ?></select></div>
                <div class="cs-field"><label>Automatic Assignment</label><select name="assignment_rule"><option value="least_open" <?= isset($mailbox['assignment_rule']) && $mailbox['assignment_rule']==='least_open' ? 'selected' : '' ?>>Least Open</option><option value="round_robin" <?= isset($mailbox['assignment_rule']) && $mailbox['assignment_rule']==='round_robin' ? 'selected' : '' ?>>Round Robin</option><option value="expertise" <?= isset($mailbox['assignment_rule']) && $mailbox['assignment_rule']==='expertise' ? 'selected' : '' ?>>Expertise Based</option></select></div>
                <div class="cs-field full"><label>Unknown Sender</label><select name="unknown_sender_policy"><option value="CreateCustomer" <?= !isset($mailbox['unknown_sender_policy']) || $mailbox['unknown_sender_policy']!=='Reject' ? 'selected' : '' ?>>Create provisional customer and ticket</option><option value="Reject" <?= isset($mailbox['unknown_sender_policy']) && $mailbox['unknown_sender_policy']==='Reject' ? 'selected' : '' ?>>Reject and log email</option></select></div>
                <?php
                    $defaultAckSubject = \App\Models\CustomerSupport\EmailChannelModel::defaultAckSubjectTemplate();
                    $defaultAckBody = \App\Models\CustomerSupport\EmailChannelModel::defaultAckBodyTemplate();
                    $defaultAckSignature = \App\Models\CustomerSupport\EmailChannelModel::defaultAckSignatureTemplate();
                    $ackSubjectValue = isset($mailbox['ack_subject_template']) && trim((string) $mailbox['ack_subject_template']) !== '' ? (string) $mailbox['ack_subject_template'] : $defaultAckSubject;
                    $ackBodyValue = isset($mailbox['ack_body_template']) && trim((string) $mailbox['ack_body_template']) !== '' ? (string) $mailbox['ack_body_template'] : $defaultAckBody;
                    $ackSignatureValue = isset($mailbox['ack_signature_template']) && trim((string) $mailbox['ack_signature_template']) !== '' ? (string) $mailbox['ack_signature_template'] : $defaultAckSignature;
                ?>
                <div class="cs-field full"><div class="cs-checks"><label class="cs-check"><input type="checkbox" name="send_acknowledgement" value="1" <?= !empty($mailbox['send_acknowledgement']) ? 'checked' : '' ?>> Send acknowledgement automatically</label></div></div>
                <div class="cs-field full"><label>Acknowledgement Subject</label><input name="ack_subject_template" maxlength="500" value="<?= esc($ackSubjectValue) ?>"></div>
                <div class="cs-field full"><label>Acknowledgement Message</label><textarea name="ack_body_template" style="min-height:180px"><?= esc($ackBodyValue) ?></textarea></div>
                <div class="cs-field full"><label>Acknowledgement Signature</label><textarea name="ack_signature_template" style="min-height:78px"><?= esc($ackSignatureValue) ?></textarea></div>
            </div></div>
            <div class="cs-modal-footer"><button type="button" class="cs-email-btn" onclick="csCloseSettings(<?= $mid ?>)">Cancel</button><button type="submit" class="cs-email-btn primary">Save Settings</button></div>
        </form>
    </div>
</div>
<?php endforeach; ?>
<div id="csEmRoutingModals"></div>
<?php endif; ?>

<script>
(function(){
    var page=document.querySelector('.cs-email-page');
    var presets={};
    try{presets=JSON.parse(page.getAttribute('data-presets')||'{}');}catch(e){presets={};}

    function $(id){return document.getElementById(id);}
    function openModal(id){var m=$(id); if(m) m.classList.add('open');}
    function closeModal(id){var m=$(id); if(m) m.classList.remove('open');}

    window.csOpenConnect=function(){
        var form=$('csConnectForm');
        form.action="<?= site_url('customer-support/email/mailboxes/connect') ?>";
        $('csConnectTitle').textContent='Connect Support Mailbox';
        $('csDisplayName').value='';
        $('csEmailAddress').value='';
        $('csMailboxName').value='';
        $('csProvider').value='gmail';
        $('csMailPassword').value='';
        $('csMailPassword').required=true;
        $('csReplaceCredential').value='1';
        $('csCredentialConfigured').style.display='none';
        $('csInbound').checked=true;
        $('csOutbound').checked=true;
        $('csAck').checked=true;
        $('csDefault').checked=true;
        $('csSameCred').checked=true;
        csApplyProvider();
        openModal('csConnectModal');
    };

    window.csCloseConnect=function(){closeModal('csConnectModal');};

    window.csOpenManage=function(mailbox){
        var form=$('csConnectForm');
        form.action="<?= site_url('customer-support/email/mailboxes') ?>/"+mailbox.id+"/connect";
        $('csConnectTitle').textContent='Manage Support Mailbox';
        $('csDisplayName').value=mailbox.display_name||'';
        $('csEmailAddress').value=mailbox.email_address||'';
        $('csMailboxName').value=mailbox.name||'';
        $('csProvider').value=mailbox.provider||'custom';
        $('csInbound').checked=!!Number(mailbox.inbound_enabled);
        $('csOutbound').checked=!!Number(mailbox.outbound_enabled);
        $('csAck').checked=!!Number(mailbox.send_acknowledgement);
        $('csDefault').checked=!!Number(mailbox.is_default);
        $('csSmtpHost').value=mailbox.smtp_host||'';
        $('csSmtpPort').value=mailbox.smtp_port||587;
        $('csSmtpEnc').value=mailbox.smtp_encryption||'tls';
        $('csSmtpUser').value=mailbox.smtp_username||'';
        $('csImapHost').value=mailbox.imap_host||'';
        $('csImapPort').value=mailbox.imap_port||993;
        $('csImapEnc').value=mailbox.imap_encryption||'ssl';
        $('csImapUser').value=mailbox.imap_username||'';
        $('csImapFolder').value=mailbox.imap_folder||'INBOX';
        $('csMailPassword').value='';
        var hasCred=!!Number(mailbox.credential_configured);
        $('csCredentialConfigured').style.display=hasCred?'block':'none';
        $('csMailPassword').required=!hasCred;
        $('csReplaceCredential').value=hasCred?'0':'1';
        $('csPasswordLabel').textContent=hasCred?'Replace credential (optional)':'App Password / Mail Password';
        csApplyProvider();
        openModal('csConnectModal');
    };

    window.csOpenBaseline=function(id,email){
        $('csBaselineEmail').textContent=email||'this mailbox';
        $('csBaselineForm').action="<?= site_url('customer-support/email/mailboxes') ?>/"+id+"/baseline";
        openModal('csBaselineModal');
    };
    window.csCloseBaseline=function(){closeModal('csBaselineModal');};
    window.csOpenSettings=function(id){openModal('csMailboxModal'+id);};
    window.csCloseSettings=function(id){closeModal('csMailboxModal'+id);};

    window.csApplyProvider=function(){
        var provider=$('csProvider').value;
        var custom=$('csCustomFields');
        var gmailHint=$('csGmailHint');
        var msHint=$('csMsHint');
        gmailHint.style.display=provider==='gmail'?'block':'none';
        msHint.style.display=provider==='microsoft365'?'block':'none';
        custom.style.display=provider==='custom'?'contents':'none';
        if(provider!=='custom' && presets[provider]){
            var p=presets[provider];
            $('csSmtpHost').value=p.smtp_host||'';
            $('csSmtpPort').value=p.smtp_port||587;
            $('csSmtpEnc').value=p.smtp_encryption||'tls';
            $('csImapHost').value=p.imap_host||'';
            $('csImapPort').value=p.imap_port||993;
            $('csImapEnc').value=p.imap_encryption||'ssl';
            $('csImapFolder').value=p.imap_folder||'INBOX';
        }
    };

    var provider=$('csProvider');
    if(provider){provider.addEventListener('change',csApplyProvider); csApplyProvider();}

    var mailPassword=$('csMailPassword');
    if(mailPassword){
        mailPassword.addEventListener('input',function(){
            if(mailPassword.value){ $('csReplaceCredential').value='1'; }
        });
    }

    document.addEventListener('click',function(e){
        if(e.target && e.target.id==='csConnectModal') csCloseConnect();
        if(e.target && e.target.id==='csBaselineModal') csCloseBaseline();
    });

    var helper=$('csRecipientHelper');
    var toInput=$('csTestToEmail');
    if(helper && toInput){
        helper.addEventListener('change',function(){ if(helper.value){ toInput.value=helper.value; toInput.focus(); } });
    }

    var detailBase=(page && page.getAttribute('data-message-detail-url')) || "<?= site_url('customer-support/email/messages') ?>";
    var canProcessEmail=(page && page.getAttribute('data-can-process')==='1');
    var csrfName=(page && page.getAttribute('data-csrf-name')) || '';
    var csrfHash=(page && page.getAttribute('data-csrf-hash')) || '';
    var drawer=$('csMsgDrawer');
    var backdrop=$('csMsgDrawerBackdrop');
    var drawerBody=$('csMsgDrawerBody');
    var drawerSub=$('csMsgDrawerSub');
    var activeRow=null;
    var currentDetail=null;
    var detailRequest=0;
    var sendInFlight=false;
    var pendingSendId=0;

    function escHtml(value){
        return String(value==null?'':value)
            .replace(/&/g,'&amp;')
            .replace(/</g,'&lt;')
            .replace(/>/g,'&gt;')
            .replace(/"/g,'&quot;')
            .replace(/'/g,'&#39;');
    }

    function fieldHtml(label, value, full){
        var text=(value==null || value==='')?' - ':String(value);
        return '<div class="cs-msg-field'+(full?' full':'')+'"><span>'+escHtml(label)+'</span><strong>'+escHtml(text)+'</strong></div>';
    }

    function statusClass(status){
        if(status==='Sent' || status==='Processed') return 'ok';
        if(status==='Failed') return 'warn';
        return '';
    }

    function updateActivityRow(msg){
        if(!msg || !msg.id) return;
        var row=document.querySelector('.cs-email-row[data-message-id="'+String(msg.id)+'"]');
        if(!row) return;
        var cells=row.querySelectorAll('td');
        if(cells.length<6) return;
        if(cells[4]){
            cells[4].innerHTML='<span class="cs-badge '+statusClass(msg.status||'')+'">'+escHtml(msg.status||'')+'</span>';
        }
        if(cells[5] && msg.sent_at){
            cells[5].textContent=msg.sent_at;
        } else if(cells[5] && msg.created_at){
            cells[5].textContent=msg.created_at;
        }
        if(activeRow===row || (activeRow && activeRow.getAttribute('data-message-id')===String(msg.id))){
            activeRow=row;
            row.classList.add('is-active');
        }
    }

    function closeMessageDrawer(){
        if(!drawer) return;
        drawer.classList.remove('open');
        if(backdrop) backdrop.classList.remove('open');
        drawer.setAttribute('aria-hidden','true');
        drawer.hidden=true;
        if(backdrop) backdrop.hidden=true;
        if(activeRow){ activeRow.classList.remove('is-active'); activeRow=null; }
        currentDetail=null;
        if(drawerBody){
            var frame=drawerBody.querySelector('#csMsgHtmlFrame');
            if(frame){ try{ frame.srcdoc=''; }catch(err){} }
        }
    }

    function openMessageDrawerShell(){
        if(!drawer) return;
        drawer.hidden=false;
        if(backdrop) backdrop.hidden=false;
        drawer.classList.add('open');
        if(backdrop) backdrop.classList.add('open');
        drawer.setAttribute('aria-hidden','false');
    }

    function setMessageTab(tab){
        var rendered=drawerBody.querySelector('#csMsgRenderedPane');
        var plain=drawerBody.querySelector('#csMsgPlainPane');
        var tabs=drawerBody.querySelectorAll('.cs-msg-tab');
        tabs.forEach(function(btn){
            btn.classList.toggle('active', btn.getAttribute('data-tab')===tab);
        });
        if(rendered) rendered.style.display = tab==='rendered' ? 'block' : 'none';
        if(plain) plain.style.display = tab==='plain' ? 'block' : 'none';
    }

    function closeSendConfirm(){
        closeModal('csMsgSendConfirmModal');
        pendingSendId=0;
        var submit=$('csMsgSendConfirmSubmit');
        if(submit){
            submit.disabled=false;
            submit.textContent='Send Now';
        }
    }

    function openSendConfirm(msg){
        if(!msg || !msg.id) return;
        pendingSendId=parseInt(msg.id,10)||0;
        var label=(msg.send_action_label==='Retry')?'Retry this email now?':'Send this email now?';
        var title=$('csMsgSendConfirmTitle');
        if(title) title.textContent=label;
        var toEl=$('csMsgSendConfirmTo');
        var subjectEl=$('csMsgSendConfirmSubject');
        var ticketEl=$('csMsgSendConfirmTicket');
        var ticketRow=$('csMsgSendConfirmTicketRow');
        var submit=$('csMsgSendConfirmSubmit');
        if(toEl) toEl.textContent=msg.to_email||' - ';
        if(subjectEl) subjectEl.textContent=msg.subject||' - ';
        if(ticketEl) ticketEl.textContent=msg.ticket_number||' - ';
        if(ticketRow) ticketRow.style.display=msg.ticket_number ? '' : 'none';
        if(submit){
            submit.disabled=false;
            submit.textContent=msg.send_action_label||'Send Now';
        }
        openModal('csMsgSendConfirmModal');
    }

    function renderMessageDetail(msg, banner){
        currentDetail=msg||null;
        var hasHtml=!!msg.has_html;
        var subject=msg.subject || 'Email message';
        if(drawerSub) drawerSub.textContent=subject;

        var html=[];
        if(banner && banner.text){
            html.push('<div class="cs-msg-banner '+escHtml(banner.type||'success')+'">'+escHtml(banner.text)+'</div>');
        }

        html.push('<section class="cs-msg-section"><h3 class="cs-msg-section-title">Email Details</h3><div class="cs-msg-grid">');
        html.push(fieldHtml('Direction', msg.direction||''));
        html.push('<div class="cs-msg-field"><span>Status</span><strong><span class="cs-badge '+statusClass(msg.status||'')+'">'+escHtml(msg.status||' - ')+'</span></strong></div>');
        html.push(fieldHtml('From', msg.from_email||''));
        html.push(fieldHtml('From Name', msg.from_name||''));
        html.push(fieldHtml('To', msg.to_email||'', true));
        if(msg.cc_email){ html.push(fieldHtml('CC', msg.cc_email, true)); }
        html.push(fieldHtml('Subject', msg.subject||'', true));
        html.push('</div></section>');

        html.push('<section class="cs-msg-section"><h3 class="cs-msg-section-title">Delivery</h3><div class="cs-msg-grid">');
        html.push(fieldHtml('Received At', msg.received_at||''));
        html.push(fieldHtml('Sent At', msg.sent_at||''));
        html.push(fieldHtml('Created At', msg.created_at||'', true));
        html.push('</div>');
        if(msg.status==='Failed' && msg.delivery_error){
            html.push('<div class="cs-msg-error"><strong>Delivery Error</strong><br>'+escHtml(msg.delivery_error)+'</div>');
        } else if(msg.status==='Queued'){
            html.push('<div class="cs-msg-loading" style="margin-top:10px">Status: Queued. Opening this drawer does not send the message.</div>');
        }
        if(canProcessEmail && msg.can_send){
            html.push('<div class="cs-msg-actions">');
            html.push('<button type="button" class="cs-email-btn primary" id="csMsgSendNowBtn">'+escHtml(msg.send_action_label||'Send Now')+'</button>');
            html.push('</div>');
            html.push('<div class="cs-msg-action-note">Sends only this message. Does not process the outbound queue.</div>');
        }
        html.push('</section>');

        html.push('<section class="cs-msg-section"><h3 class="cs-msg-section-title">Message</h3>');
        if(hasHtml){
            html.push('<div class="cs-msg-tabs">');
            html.push('<button type="button" class="cs-msg-tab active" data-tab="rendered">Rendered</button>');
            html.push('<button type="button" class="cs-msg-tab" data-tab="plain">Plain Text</button>');
            html.push('</div>');
            html.push('<div id="csMsgRenderedPane"><iframe id="csMsgHtmlFrame" class="cs-msg-preview-frame" title="Rendered email preview" sandbox="allow-same-origin" referrerpolicy="no-referrer"></iframe></div>');
            html.push('<div id="csMsgPlainPane" style="display:none"><pre class="cs-msg-plain">'+escHtml(msg.body_text||'')+'</pre></div>');
        } else if(msg.body_text){
            html.push('<pre class="cs-msg-plain">'+escHtml(msg.body_text)+'</pre>');
        } else {
            html.push('<div class="cs-msg-empty">No message body was stored for this email.</div>');
        }
        html.push('</section>');

        html.push('<section class="cs-msg-section"><h3 class="cs-msg-section-title">Ticket</h3>');
        if(msg.ticket_number){
            html.push('<div class="cs-msg-grid">'+fieldHtml('Ticket Number', msg.ticket_number, true)+'</div>');
            html.push('<div class="cs-msg-ticket-actions" style="margin-top:12px">');
            html.push('<a class="cs-email-btn primary" href="'+escHtml(msg.ticket_url||('#') )+'">Open Ticket</a>');
            html.push('</div>');
        } else {
            html.push('<div class="cs-msg-empty">No ticket is linked to this email.</div>');
        }
        html.push('</section>');

        drawerBody.innerHTML=html.join('');

        if(hasHtml){
            var frame=drawerBody.querySelector('#csMsgHtmlFrame');
            if(frame){
                try{ frame.srcdoc=msg.body_html||''; }catch(err){
                    frame.removeAttribute('srcdoc');
                    frame.src='about:blank';
                }
            }
            drawerBody.querySelectorAll('.cs-msg-tab').forEach(function(btn){
                btn.addEventListener('click', function(){ setMessageTab(btn.getAttribute('data-tab')); });
            });
        }

        var sendBtn=drawerBody.querySelector('#csMsgSendNowBtn');
        if(sendBtn){
            sendBtn.addEventListener('click', function(){
                if(sendInFlight) return;
                openSendConfirm(msg);
            });
        }
    }

    function performSendNow(messageId){
        messageId=parseInt(messageId,10)||0;
        if(messageId<=0 || sendInFlight) return;
        sendInFlight=true;

        var submit=$('csMsgSendConfirmSubmit');
        if(submit){
            submit.disabled=true;
            submit.textContent='Sending - ?';
        }
        var inlineBtn=drawerBody ? drawerBody.querySelector('#csMsgSendNowBtn') : null;
        if(inlineBtn){
            inlineBtn.disabled=true;
            inlineBtn.textContent='Sending - ?';
        }

        var body=new URLSearchParams();
        if(csrfName && csrfHash){ body.set(csrfName, csrfHash); }

        fetch(detailBase.replace(/\/$/,'')+'/'+messageId+'/send', {
            method:'POST',
            credentials:'same-origin',
            headers:{
                'Accept':'application/json',
                'X-Requested-With':'XMLHttpRequest',
                'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'
            },
            body:body.toString()
        }).then(function(res){
            return res.json().then(function(payload){
                return {ok:res.ok, status:res.status, payload:payload};
            }).catch(function(){
                return {ok:false, status:res.status, payload:{message:'Unable to parse send response.'}};
            });
        }).then(function(result){
            sendInFlight=false;
            closeSendConfirm();

            if(!result.ok || !result.payload || !result.payload.success || !result.payload.email){
                var err=(result.payload && result.payload.message) ? result.payload.message : 'Unable to send email.';
                if(currentDetail){
                    renderMessageDetail(currentDetail, {type:'error', text:err});
                } else if(drawerBody){
                    drawerBody.innerHTML='<div class="cs-msg-error-banner">'+escHtml(err)+'</div>';
                }
                return;
            }

            var updated=result.payload.email;
            updateActivityRow(updated);
            renderMessageDetail(updated, {
                type:'success',
                text:(result.payload.message || 'Email sent successfully.')
            });
        }).catch(function(){
            sendInFlight=false;
            closeSendConfirm();
            if(currentDetail){
                renderMessageDetail(currentDetail, {type:'error', text:'Unable to send email.'});
            }
        });
    }

    function openMessageDetail(messageId, row){
        messageId=parseInt(messageId,10)||0;
        if(messageId<=0 || !drawerBody) return;

        if(activeRow) activeRow.classList.remove('is-active');
        activeRow=row||null;
        if(activeRow) activeRow.classList.add('is-active');

        openMessageDrawerShell();
        if(drawerSub) drawerSub.textContent='Loading message #'+messageId+' - ?';
        drawerBody.innerHTML='<div class="cs-msg-loading">Loading message - ?</div>';

        var reqId=++detailRequest;
        fetch(detailBase.replace(/\/$/,'')+'/'+messageId, {
            method:'GET',
            credentials:'same-origin',
            headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}
        }).then(function(res){
            return res.json().then(function(payload){
                return {ok:res.ok, status:res.status, payload:payload};
            }).catch(function(){
                return {ok:false, status:res.status, payload:{message:'Unable to parse email details.'}};
            });
        }).then(function(result){
            if(reqId!==detailRequest) return;
            if(!result.ok || !result.payload || !result.payload.success || !result.payload.message){
                var err=(result.payload && result.payload.message) ? result.payload.message : 'Email message not found.';
                drawerBody.innerHTML='<div class="cs-msg-error-banner">'+escHtml(err)+'</div>';
                if(drawerSub) drawerSub.textContent='Unable to load message';
                return;
            }
            renderMessageDetail(result.payload.message);
        }).catch(function(){
            if(reqId!==detailRequest) return;
            drawerBody.innerHTML='<div class="cs-msg-error-banner">Unable to load email message details.</div>';
            if(drawerSub) drawerSub.textContent='Unable to load message';
        });
    }

    document.addEventListener('click', function(e){
        var row = e.target && e.target.closest ? e.target.closest('.cs-email-row[data-message-id]') : null;
        if (!row || (e.target.closest && e.target.closest('a'))) return;
        openMessageDetail(row.getAttribute('data-message-id'), row);
    });
    document.addEventListener('keydown', function(e){
        var row = e.target && e.target.classList && e.target.classList.contains('cs-email-row') ? e.target : null;
        if (!row || (e.key !== 'Enter' && e.key !== ' ')) return;
        e.preventDefault();
        openMessageDetail(row.getAttribute('data-message-id'), row);
    });

    if($('csMsgDrawerClose')){
        $('csMsgDrawerClose').addEventListener('click', closeMessageDrawer);
    }
    if(backdrop){
        backdrop.addEventListener('click', closeMessageDrawer);
    }
    if($('csMsgSendConfirmClose')){
        $('csMsgSendConfirmClose').addEventListener('click', closeSendConfirm);
    }
    if($('csMsgSendConfirmCancel')){
        $('csMsgSendConfirmCancel').addEventListener('click', closeSendConfirm);
    }
    if($('csMsgSendConfirmSubmit')){
        $('csMsgSendConfirmSubmit').addEventListener('click', function(){
            if(sendInFlight) return;
            performSendNow(pendingSendId);
        });
    }
    document.addEventListener('click', function(e){
        if(e.target && e.target.id==='csMsgSendConfirmModal') closeSendConfirm();
    });
    document.addEventListener('click', function(e){
        if(e.target && e.target.id==='csTestModal') e.target.classList.remove('open');
    });
    document.addEventListener('keydown', function(e){
        if(e.key==='Escape'){
            if($('csTestModal') && $('csTestModal').classList.contains('open')){
                $('csTestModal').classList.remove('open');
                return;
            }
            if($('csMsgSendConfirmModal') && $('csMsgSendConfirmModal').classList.contains('open')){
                closeSendConfirm();
                return;
            }
            if(drawer && drawer.classList.contains('open')){
                closeMessageDrawer();
            }
        }
    });
})();
</script>
<?php if ($csEmailAwait): ?>
<script>
(function () {
    var page = document.querySelector('.cs-email-page');
    var endpoint = page ? page.getAttribute('data-json-endpoint') : '';
    if (!endpoint) return;
    var base = <?= json_encode(site_url('customer-support/email/mailboxes')) ?>;
    var csrf = <?= json_encode(csrf_field()) ?>;
    var canManage = <?= $canManage ? 'true' : 'false' ?>;
    var canProcess = <?= $canProcess ? 'true' : 'false' ?>;
    var ackSubject = <?= json_encode(\App\Models\CustomerSupport\EmailChannelModel::defaultAckSubjectTemplate()) ?>;
    var ackBody = <?= json_encode(\App\Models\CustomerSupport\EmailChannelModel::defaultAckBodyTemplate()) ?>;
    var ackSignature = <?= json_encode(\App\Models\CustomerSupport\EmailChannelModel::defaultAckSignatureTemplate()) ?>;

    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    function setText(id, value) {
        var node = document.getElementById(id);
        if (node) node.textContent = value;
    }
    function fail(message) {
        ['csEmKpiMailboxes','csEmKpiIn','csEmKpiOut','csEmKpiSuccess','csEmOut7','csEmSent','csEmFailed','csEmPending','csEmRate'].forEach(function (id) {
            setText(id, '\u2014');
        });
        var rows = document.getElementById('csEmMailboxRows');
        if (rows) rows.innerHTML = '<tr><td colspan="6">' + text(message) + '</td></tr>';
        var activity = document.getElementById('csEmActivity');
        if (activity) activity.innerHTML = '<div class="cs-email-empty">' + text(message) + '</div>';
        setText('csEmSmtpSub', '\u2014');
        setText('csEmSmtpBody', message);
        var note = document.getElementById('csEmReadyNote');
        if (note) note.innerHTML = '<div class="cs-email-warning">' + text(message) + '</div>';
    }
    function teamName(teams, id) {
        var found = '';
        (teams || []).forEach(function (team) {
            if (String(team.id) === String(id)) found = team.name || ('Team #' + id);
        });
        return found || 'Not assigned';
    }
    function mailboxRow(mailbox, teams, imapAvailable) {
        var id = parseInt(mailbox.id, 10) || 0;
        if (id < 1) return '';
        var active = !mailbox.status || mailbox.status === 'Active';
        var baseline = !!Number(mailbox.baseline_initialized);
        var teamId = parseInt(mailbox.default_team_id, 10) || 0;
        var last = mailbox.last_polled_at ? String(mailbox.last_polled_at) : '';
        var checked = !active ? 'Paused' : (last === '' ? 'Not synced' : text(last));
        if (active && last !== '') {
            var seen = Date.parse(last.replace(' ', 'T'));
            if (!isNaN(seen) && (Date.now() - seen) > (3 * 24 * 60 * 60 * 1000)) checked += ' <span class="cs-badge warn">Stale</span>';
        }
        var actions = '';
        if (canManage) {
            actions += '<button class="cs-email-btn" type="button" data-cs-manage="' + id + '">Edit</button>';
            actions += '<form method="post" action="' + base + '/' + id + '/test">' + csrf + '<button class="cs-email-btn" type="submit">Test</button></form>';
            actions += '<details class="cs-more"><summary aria-label="More mailbox actions"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="6" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="18" cy="12" r="1"/></svg></summary><div class="cs-more-menu">';
            if (!Number(mailbox.is_default) && active) {
                actions += '<form method="post" action="' + base + '/' + id + '/default">' + csrf + '<button class="cs-email-btn" type="submit">Set as Default</button></form>';
            }
            actions += '<button class="cs-email-btn" type="button" onclick="csOpenSettings(' + id + ')">Routing</button>';
            if (active) {
                actions += '<form method="post" action="' + base + '/' + id + '/deactivate" onsubmit="return confirm(\'Pause this mailbox? Email history is kept.\');">' + csrf + '<button class="cs-email-btn" type="submit">Pause</button></form>';
            } else {
                actions += '<form method="post" action="' + base + '/' + id + '/activate">' + csrf + '<button class="cs-email-btn" type="submit">Activate</button></form>';
            }
            if (!baseline) {
                actions += '<button class="cs-email-btn warn" type="button" data-cs-baseline="' + id + '">Inbox Baseline</button>';
            }
            if (canProcess && active) {
                actions += '<form method="post" action="' + base + '/' + id + '/fetch">' + csrf + '<button class="cs-email-btn" type="submit"' + ((!imapAvailable || !baseline) ? ' disabled' : '') + '>Fetch Now</button></form>';
            }
            actions += '</div></details>';
        }
        return '<tr><td>' + text(mailbox.email_address || '') + (Number(mailbox.is_default) ? ' <span class="cs-badge blue">Default</span>' : '') + '</td><td>' + text(mailbox.display_name || mailbox.name || '') + '</td><td>' + text(teamName(teams, teamId)) + '</td><td><span class="cs-badge ' + (active ? 'ok' : 'warn') + '">' + (active ? 'Active' : 'Paused') + '</span></td><td>' + checked + '</td><td><div class="cs-mailbox-actions">' + actions + '</div></td></tr>';
    }
    function routingModal(mailbox, products, teams) {
        var id = parseInt(mailbox.id, 10) || 0;
        var productOptions = '<option value="">Select product</option>';
        (products || []).forEach(function (product) {
            var pid = parseInt(product.id, 10) || 0;
            var name = product.product_name || product.name || 'Product';
            productOptions += '<option value="' + pid + '"' + (String(mailbox.default_product_id) === String(pid) ? ' selected' : '') + '>' + text(name) + '</option>';
        });
        var teamOptions = '<option value="">Leave unassigned</option>';
        (teams || []).forEach(function (team) {
            var tid = parseInt(team.id, 10) || 0;
            teamOptions += '<option value="' + tid + '"' + (String(mailbox.default_team_id) === String(tid) ? ' selected' : '') + '>' + text(team.name || 'Team') + '</option>';
        });
        function selected(name, value) { return String(mailbox[name] || '') === value ? ' selected' : ''; }
        return '<div class="cs-modal" id="csMailboxModal' + id + '"><div class="cs-modal-box"><div class="cs-modal-head"><div><h2 class="cs-modal-title">Routing &amp; Acknowledgement</h2><div class="cs-email-card-sub">' + text(mailbox.email_address || '') + '</div></div><button class="cs-modal-close" type="button" onclick="csCloseSettings(' + id + ')">x</button></div><form method="post" action="' + base + '/' + id + '/save">' + csrf + '<div class="cs-modal-body"><div class="cs-email-form-grid"><div class="cs-field"><label>Default Product</label><select name="default_product_id">' + productOptions + '</select></div><div class="cs-field"><label>Default Team</label><select name="default_team_id">' + teamOptions + '</select></div><div class="cs-field"><label>Default Priority</label><select name="default_priority"><option' + selected('default_priority','Medium') + '>Medium</option><option' + selected('default_priority','High') + '>High</option><option' + selected('default_priority','Critical') + '>Critical</option><option' + selected('default_priority','Low') + '>Low</option></select></div><div class="cs-field"><label>Automatic Assignment</label><select name="assignment_rule"><option value="least_open"' + selected('assignment_rule','least_open') + '>Least Open</option><option value="round_robin"' + selected('assignment_rule','round_robin') + '>Round Robin</option><option value="expertise"' + selected('assignment_rule','expertise') + '>Expertise Based</option></select></div><div class="cs-field full"><label>Unknown Sender</label><select name="unknown_sender_policy"><option value="CreateCustomer"' + (mailbox.unknown_sender_policy === 'Reject' ? '' : ' selected') + '>Create provisional customer and ticket</option><option value="Reject"' + (mailbox.unknown_sender_policy === 'Reject' ? ' selected' : '') + '>Reject and log email</option></select></div><div class="cs-field full"><div class="cs-checks"><label class="cs-check"><input type="checkbox" name="send_acknowledgement" value="1"' + (Number(mailbox.send_acknowledgement) ? ' checked' : '') + '> Send acknowledgement automatically</label></div></div><div class="cs-field full"><label>Acknowledgement Subject</label><input name="ack_subject_template" maxlength="500" value="' + text(mailbox.ack_subject_template || ackSubject) + '"></div><div class="cs-field full"><label>Acknowledgement Message</label><textarea name="ack_body_template" style="min-height:180px">' + text(mailbox.ack_body_template || ackBody) + '</textarea></div><div class="cs-field full"><label>Acknowledgement Signature</label><textarea name="ack_signature_template" style="min-height:78px">' + text(mailbox.ack_signature_template || ackSignature) + '</textarea></div></div></div><div class="cs-modal-footer"><button type="button" class="cs-email-btn" onclick="csCloseSettings(' + id + ')">Cancel</button><button type="submit" class="cs-email-btn primary">Save Settings</button></div></form></div></div>';
    }
    document.addEventListener('click', function (event) {
        var manage = event.target && event.target.closest ? event.target.closest('[data-cs-manage]') : null;
        if (manage && window.csOpenManage && window.csEmailMailboxes) {
            var mailbox = window.csEmailMailboxes[manage.getAttribute('data-cs-manage')];
            if (mailbox) window.csOpenManage(mailbox);
        }
        var baseline = event.target && event.target.closest ? event.target.closest('[data-cs-baseline]') : null;
        if (baseline && window.csOpenBaseline && window.csEmailMailboxes) {
            var box = window.csEmailMailboxes[baseline.getAttribute('data-cs-baseline')];
            if (box) window.csOpenBaseline(box.id, box.email_address || '');
        }
    });
    fetch(endpoint, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, credentials: 'same-origin'})
        .then(function (response) { return response.json().then(function (body) { return {ok: response.ok, body: body}; }); })
        .then(function (result) {
            if (!result.ok || !result.body || !result.body.success || !result.body.data) {
                fail((result.body && result.body.message) || 'Unable to load the email channel.');
                return;
            }
            var data = result.body.data;
            var stats = data.emailStats || {};
            setText('csEmKpiMailboxes', stats.mailboxes == null ? '0' : String(stats.mailboxes));
            setText('csEmKpiIn', stats.inbound_7d == null ? '0' : String(stats.inbound_7d));
            setText('csEmKpiOut', stats.outbound_7d == null ? '0' : String(stats.outbound_7d));
            setText('csEmKpiSuccess', stats.delivery_success == null ? 'No data yet' : (stats.delivery_success + '%'));
            setText('csEmOut7', stats.outbound_7d == null ? '0' : String(stats.outbound_7d));
            setText('csEmSent', stats.outbound_sent_7d == null ? '0' : String(stats.outbound_sent_7d));
            setText('csEmFailed', stats.outbound_failed_7d == null ? '0' : String(stats.outbound_failed_7d));
            setText('csEmPending', stats.outbound_pending_7d == null ? '0' : String(stats.outbound_pending_7d));
            setText('csEmRate', stats.delivery_success == null ? 'No data yet' : (stats.delivery_success + '%'));
            if (data.providerPresets) page.setAttribute('data-presets', JSON.stringify(data.providerPresets));
            var mailboxes = data.mailboxes || [];
            window.csEmailMailboxes = {};
            mailboxes.forEach(function (mailbox) { window.csEmailMailboxes[String(mailbox.id)] = mailbox; });
            var rows = document.getElementById('csEmMailboxRows');
            if (rows) {
                rows.innerHTML = mailboxes.length ? mailboxes.map(function (mailbox) { return mailboxRow(mailbox, data.emailTeams || [], !!data.imapAvailable); }).join('') : '<tr><td colspan="6">No support email address configured</td></tr>';
            }
            var holder = document.getElementById('csEmRoutingModals');
            if (holder && canManage) {
                holder.innerHTML = mailboxes.map(function (mailbox) { return routingModal(mailbox, data.emailProducts || [], data.emailTeams || []); }).join('');
            }
            var def = data.configuredMailbox || null;
            setText('csEmSmtpSub', def && def.email_address ? def.email_address : 'No default mailbox');
            var smtpBody = document.getElementById('csEmSmtpBody');
            if (smtpBody) {
                if (!def || !def.smtp_host) smtpBody.textContent = 'Not Configured. Add a mailbox to set the outgoing server.';
                else smtpBody.innerHTML = '<div class="cs-email-kv"><span>SMTP Server</span><strong>' + text(def.smtp_host) + '</strong><span>Port / Encryption</span><strong>' + text((def.smtp_port || '') + ' / ' + (def.smtp_encryption || '')) + '</strong><span>Authentication</span><strong>' + (Number(def.credential_configured) ? 'Stored credential' : 'Not configured') + '</strong><span>From Address</span><strong>' + text((def.display_name || '') + ' <' + (def.email_address || '') + '>') + '</strong><span>Reply-To</span><strong>' + text(def.email_address || 'Not configured') + '</strong><span>Connection Status</span><strong>Not Tested</strong><span>Last Tested</span><strong>Not recorded</strong></div>' + (canManage ? '<p style="margin:12px 0 0"><button class="cs-email-btn" type="button" data-cs-manage="' + def.id + '">Edit Settings</button></p>' : '');
            }
            var routeRows = document.getElementById('csEmRouteRows');
            if (routeRows) {
                routeRows.innerHTML = mailboxes.length ? mailboxes.map(function (mailbox) {
                    var teamId = parseInt(mailbox.default_team_id, 10) || 0;
                    var active = !mailbox.status || mailbox.status === 'Active';
                    return '<tr><td>' + text(mailbox.email_address || '') + '</td><td>' + (teamId > 0 ? 'Mailbox default team' : 'No mailbox team') + (mailbox.default_priority ? ' · ' + text(mailbox.default_priority) : '') + '</td><td>' + text(teamName(data.emailTeams || [], teamId)) + '</td><td>' + (active ? 'Active' : 'Paused') + '</td></tr>';
                }).join('') : '<tr><td colspan="4">No routing is configured.</td></tr>';
            }
            var ackList = document.getElementById('csEmAckList');
            if (ackList) {
                ackList.innerHTML = mailboxes.length ? mailboxes.map(function (mailbox) {
                    var id = parseInt(mailbox.id, 10) || 0;
                    return '<div style="display:flex;justify-content:space-between;gap:8px;align-items:center;padding:8px 0;border-bottom:1px solid var(--cs-border)"><div><strong>New Ticket Acknowledgement</strong><div class="cs-email-card-sub">' + text(mailbox.email_address || '') + '</div></div>' + (canManage && id > 0 ? '<button class="cs-email-btn" type="button" onclick="csOpenSettings(' + id + ')">Edit</button>' : '') + '</div>';
                }).join('') : '<p class="cs-email-empty">Add a mailbox before editing templates.</p>';
            }
            var smtpTest = document.getElementById('csEmSmtpTest');
            if (smtpTest) {
                var smtpButton = smtpTest.querySelector('button');
                if (def && def.id && canManage) {
                    smtpTest.action = base + '/' + def.id + '/test';
                    if (smtpButton) smtpButton.disabled = false;
                } else if (smtpButton) {
                    smtpButton.disabled = true;
                }
            }
            var add = document.getElementById('csEmAdd');
            if (add) add.hidden = !(data.ready && data.credentialEncryptionReady);
            var note = document.getElementById('csEmReadyNote');
            if (note) {
                if (data.configuration_unavailable) note.innerHTML = '<div class="cs-email-warning"><strong>Email configuration is unavailable.</strong></div>';
                else if (!data.ready) note.innerHTML = '<div class="cs-email-warning"><strong>Email tables are not ready.</strong> Install Build 11 / Build 26 Customer Support email migrations.</div>';
                else if (!data.credentialEncryptionReady) note.innerHTML = '<div class="cs-email-warning"><strong>Credential encryption unavailable.</strong> OpenSSL AES-256-GCM is required to store mailbox passwords securely.</div>';
                else note.innerHTML = '';
            }
            var messages = data.emailMessages || [];
            var activity = document.getElementById('csEmActivity');
            if (activity) {
                if (!messages.length) activity.innerHTML = '<div class="cs-email-empty">No email activity yet.</div>';
                else {
                    var html = '<div class="cs-email-table-wrap"><table class="cs-email-table" data-cs-module="email"><thead><tr><th>Direction</th><th>Ticket</th><th>From / To</th><th>Subject</th><th>Status</th><th>Time</th></tr></thead><tbody>';
                    messages.forEach(function (row) {
                        var id = parseInt(row.id, 10) || 0;
                        var inbound = row.direction === 'Inbound';
                        var status = row.status || '';
                        var badge = (status === 'Processed' || status === 'Sent') ? 'ok' : (status === 'Failed' ? 'warn' : '');
                        var ticket = row.ticket_number ? '<a class="cs-email-ticket" href="<?= site_url('customer-support/tickets') ?>/' + encodeURIComponent(row.ticket_number) + '" onclick="event.stopPropagation()">' + text(row.ticket_number) + '</a>' : ' - ';
                        html += '<tr class="cs-email-row" tabindex="0" role="button" data-message-id="' + id + '"><td><span class="cs-badge ' + (inbound ? 'blue' : 'ok') + '">' + text(row.direction || '') + '</span></td><td>' + ticket + '</td><td>' + text(inbound ? (row.from_email || '') : (row.to_email || '')) + '</td><td class="cs-email-subject">' + text(row.subject || '') + '</td><td><span class="cs-badge ' + badge + '">' + text(status) + '</span></td><td>' + text(row.created_at || '') + '</td></tr>';
                    });
                    activity.innerHTML = html + '</tbody></table></div>';
                }
            }
            var act = data.emailActivity || {};
            setText('csEmPager', (act.total || 0) + ' records | page ' + (act.page || 1) + ' of ' + (act.pages || 1));
            var testBox = document.querySelector('#csTestModal select[name="mailbox_id"]');
            if (testBox) {
                testBox.innerHTML = '';
                mailboxes.forEach(function (mailbox) {
                    if (mailbox.status && mailbox.status !== 'Active') return;
                    var option = document.createElement('option');
                    option.value = mailbox.id;
                    option.textContent = (mailbox.display_name || 'Support') + ' | ' + (mailbox.email_address || '');
                    if (def && String(def.id) === String(mailbox.id)) option.selected = true;
                    testBox.appendChild(option);
                });
                var allow = canProcess && !!data.ready && !!(def && def.id);
                testBox.disabled = !allow;
                ['csTestToEmail'].forEach(function (id) {
                    var input = document.getElementById(id);
                    if (input) input.disabled = !allow;
                });
                var send = document.querySelector('#csTestModal button[type="submit"]');
                if (send) send.disabled = !allow;
            }
        })
        .catch(function () { fail('Unable to load the email channel.'); });
})();
</script>
<?php endif; ?>
