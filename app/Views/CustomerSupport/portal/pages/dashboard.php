<?php
$csPortalJson = isset($portalJsonEndpoint) ? (string) $portalJsonEndpoint : '';
$d = isset($portalDashboard) && is_array($portalDashboard) ? $portalDashboard : array();
$stats = isset($d['stats']) ? $d['stats'] : array();
$recent = isset($d['recent_tickets']) ? $d['recent_tickets'] : array();
?>
<style>.stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:20px}.stat{padding:18px}.stat small{color:#6d778a}.stat b{display:block;font-size:28px;margin-top:6px}.recent{padding:6px 0}.row{display:grid;grid-template-columns:minmax(190px,max-content) minmax(0,1fr) 150px 140px;gap:16px;padding:16px 20px;border-top:1px solid #eef1f5;align-items:center}.row:first-child{border-top:0}.ticket-id{font-weight:800;color:#3157d5;white-space:nowrap}.subject{font-weight:700}.muted{color:#6d778a;font-size:12px}.pill{display:inline-flex;padding:6px 9px;border-radius:999px;background:#eef2ff;color:#3157d5;font-weight:700;font-size:12px}@media(max-width:900px){.stats{grid-template-columns:1fr 1fr}.row{grid-template-columns:1fr}.hide-sm{display:none}}</style>
<div class="page-head"><div><h1>Support overview</h1><p>Track requests for <?=esc(isset($portalContext['company']['name'])?$portalContext['company']['name']:'your company')?>.</p><?php if(!empty($portalWelcome)):?><p><?=esc($portalWelcome)?></p><?php endif;?></div><a class="btn btn-primary" href="<?=esc(site_url('customer-support/portal/tickets/create'))?>">＋ Create ticket</a></div>
<div class="stats">
  <div class="card stat"><small>Open</small><b data-cs-stat="open"><?= $csPortalJson !== '' ? '...' : (int)($stats['open']??0) ?></b></div>
  <div class="card stat"><small>Waiting for you</small><b data-cs-stat="waiting_customer"><?= $csPortalJson !== '' ? '...' : (int)($stats['waiting_customer']??0) ?></b></div>
  <div class="card stat"><small>Resolved</small><b data-cs-stat="resolved"><?= $csPortalJson !== '' ? '...' : (int)($stats['resolved']??0) ?></b></div>
  <div class="card stat"><small>Total tickets</small><b data-cs-stat="total"><?= $csPortalJson !== '' ? '...' : (int)($stats['total']??0) ?></b></div>
</div>
<div class="card">
  <div style="padding:18px 20px;display:flex;justify-content:space-between;align-items:center"><div><strong style="font-size:16px">Recent tickets</strong><div class="muted">Latest activity visible to your account</div></div><a class="btn btn-light" href="<?=esc(site_url('customer-support/portal/tickets'))?>">View all</a></div>
  <div class="recent" id="csPortalRecent">
    <?php if ($csPortalJson !== ''): ?><div style="padding:28px 20px;color:#6d778a">Loading tickets...</div><?php elseif(empty($recent)):?><div style="padding:28px 20px;color:#6d778a">No tickets yet. Create your first support request.</div><?php endif;?>
    <?php if ($csPortalJson === ''): ?>
    <?php foreach($recent as $t):?><div class="row"><a class="ticket-id" href="<?=esc(site_url('customer-support/portal/tickets/'.rawurlencode($t['id'])))?>"><?=esc($t['id'])?></a><div><div class="subject"><?=esc($t['subject'])?></div><div class="muted"><?=esc($t['product'])?> · Updated <?=esc($t['updated_relative'])?></div></div><div class="hide-sm"><?=esc($t['priority'])?></div><div><span class="pill"><?=esc($t['status_label'])?></span></div></div>    <?php endforeach; endif; ?>
  </div>
</div>
