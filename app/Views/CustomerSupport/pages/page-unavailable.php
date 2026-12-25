<?php
/**
 * Shown when the shell receives an unrecognized $page key.
 * Must never silently fall back to the Dashboard.
 */
$requested = isset($page) ? (string) $page : '';
?>
<div style="max-width:40rem;margin:48px auto;padding:24px;border:1px solid var(--cs-border,#e4e9f2);border-radius:12px;background:var(--cs-surface,#fff);">
    <h1 style="margin:0 0 8px;font-size:1.35rem;">This page is not available</h1>
    <p style="margin:0 0 16px;color:var(--cs-text-muted,#64748b);line-height:1.5;">
        Customer Support could not open the requested screen
        <?php if ($requested !== ''): ?>
            (<code><?= esc($requested) ?></code>)
        <?php endif; ?>.
        Use the sidebar to continue, or return to Integrations.
    </p>
    <p style="margin:0;">
        <a href="<?= esc(site_url('customer-support/integrations')) ?>" style="font-weight:600;">← Back to Integrations</a>
        &nbsp;·&nbsp;
        <a href="<?= esc(site_url('customer-support/dashboard')) ?>" style="font-weight:600;">Open Dashboard</a>
    </p>
</div>
