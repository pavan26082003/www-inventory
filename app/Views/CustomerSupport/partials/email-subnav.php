<?php
$csEmailNav = isset($csEmailNav) ? (string) $csEmailNav : 'overview';
$csEmailLinks = array(
    'overview' => array('Overview', site_url('customer-support/email')),
    'addresses' => array('Email Addresses', site_url('customer-support/email') . '#cs-email-addresses'),
    'templates' => array('Email Templates', site_url('customer-support/email/templates')),
    'activity' => array('Email Activity', site_url('customer-support/email') . '#cs-email-activity')
);
?>
<nav class="cs-email-subnav" aria-label="Email">
    <?php foreach ($csEmailLinks as $key => $link): ?>
        <a class="<?= $csEmailNav === $key ? 'active' : '' ?>" href="<?= esc($link[1], 'attr') ?>"><?= esc($link[0]) ?></a>
    <?php endforeach; ?>
</nav>
<style>
.cs-email-subnav{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 14px}
.cs-email-subnav a{height:34px;display:inline-flex;align-items:center;padding:0 12px;border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface);color:var(--cs-text-muted);text-decoration:none;font-size:13px;font-weight:650}
.cs-email-subnav a.active{color:var(--cs-brand);border-color:var(--cs-brand);background:var(--cs-brand-soft)}
</style>
