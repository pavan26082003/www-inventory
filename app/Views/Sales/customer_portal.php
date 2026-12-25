<?php
$esc = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$page = is_array($page ?? null) ? $page : array();
$tickets = is_array($tickets ?? null) ? $tickets : array();
$products = is_array($products ?? null) ? $products : array();
$query = is_array($query ?? null) ? $query : array();
$thread = is_array($thread ?? null) ? $thread : null;
$note = (string) ($note ?? '');
$isError = !empty($isError);
$threadError = (string) ($threadError ?? '');
$view = (string) ($view ?? 'overview');
$screen = $view;
if ($screen === '' || $screen === 'support') {
    $screen = 'overview';
} elseif ($screen === 'faq' || $screen === 'help') {
    $screen = 'help';
} elseif ($screen === 'ticket') {
    $screen = 'create';
} elseif ($screen === 'tickets') {
    $screen = 'tickets';
}
if (!$page) {
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Link not valid</title></head><body style="font-family:Segoe UI,sans-serif;background:#f4f6f8;color:#1f2937;padding:48px"><div style="max-width:460px;margin:0 auto;background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:28px"><h1 style="font-size:22px;margin:0 0 8px">This link is not valid</h1><p>' . $esc($note !== '' ? $note : 'Open the link from your purchase email.') . '</p></div></body></html>';
    return;
}
$token = (string) $page['token'];
$base = site_url('sales/customer-after-sales/' . $token);
$href = static function ($target, array $extra = array()) use ($base) {
    $q = $extra;
    if ($target !== 'overview') {
        $q = array('view' => $target) + $extra;
    } else {
        $q = array('view' => 'support') + $extra;
    }
    return $base . '?' . http_build_query($q);
};
$person = trim((string) ($page['contact'] ?? ''));
if ($person === '' || strcasecmp($person, 'Customer') === 0) {
    $person = trim((string) ($page['customer'] ?? ''));
}
if ($person === '') {
    $person = 'Customer';
}
$company = (string) ($page['customer'] ?? '');
$productName = (string) ($page['product'] ?? '');
$initial = strtoupper(substr($person, 0, 1));
$purchasedLabel = '';
if (!empty($page['purchased'])) {
    $ts = strtotime((string) $page['purchased']);
    $purchasedLabel = $ts ? date('d M Y', $ts) : (string) $page['purchased'];
}
$ago = static function ($value) {
    $ts = strtotime((string) $value);
    if (!$ts) {
        return '—';
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        return (int) floor($diff / 60) . ' min ago';
    }
    if ($diff < 86400) {
        return (int) floor($diff / 3600) . ' hrs ago';
    }
    if ($diff < 604800) {
        return (int) floor($diff / 86400) . ' days ago';
    }
    return date('d M Y, H:i', $ts);
};
$pill = static function ($statusKey) use ($esc) {
    $map = array(
        'new' => array('New', 'new'),
        'open' => array('Open', 'open'),
        'in_progress' => array('In Progress', 'progress'),
        'pending_customer' => array('Waiting for you', 'wait'),
        'resolved' => array('Resolved', 'done'),
        'closed' => array('Closed', 'closed'),
    );
    $row = $map[$statusKey] ?? array(ucfirst(str_replace('_', ' ', (string) $statusKey)), 'open');
    return '<span class="pill pill-' . $esc($row[1]) . '">' . $esc($row[0]) . '</span>';
};
$openKeys = array('new', 'open', 'in_progress');
$openCount = 0;
$waitCount = 0;
$resolvedCount = 0;
foreach ($tickets as $ticket) {
    $key = (string) ($ticket['status_key'] ?? '');
    if (in_array($key, $openKeys, true)) {
        $openCount++;
    } elseif ($key === 'pending_customer') {
        $waitCount++;
    } elseif (in_array($key, array('resolved', 'closed'), true)) {
        $resolvedCount++;
    }
}
$nav = array(
    'overview' => array('Overview', $href('overview')),
    'tickets' => array('Tickets', $href('tickets')),
    'create' => array('Create Ticket', $href('ticket')),
    'help' => array('Help Center', $href('help')),
);
$active = in_array($screen, array('thread', 'created'), true) ? 'tickets' : $screen;
if ($screen === 'question' || $screen === 'complaint' || $screen === 'feedback' || $screen === 'done') {
    $active = 'help';
}
$categories = array(
    'Installation & Setup' => 'Installation, setup, and first use.',
    'Technical Issue' => 'Something is not working as expected.',
    'Product Information' => 'A question about the product you bought.',
    'Warranty / Replacement' => 'Warranty, repair, or replacement.',
    'Billing / Order' => 'Invoice, payment, or this order.',
    'Other' => 'Anything else about this purchase.',
);
$priorities = array('Low', 'Medium', 'High', 'Critical');
$accept = '.jpg,.jpeg,.png,.webp,.gif,.pdf,.txt,.log,.csv';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>E-Factor Support</title>
<style>
:root { --bg:#f4f6f8; --card:#fff; --ink:#1f2937; --muted:#6b7280; --line:#e5e7eb; --blue:#2563eb; --blue-soft:#eff6ff; --shadow:0 8px 24px rgba(15,23,42,.06); }
* { box-sizing:border-box; }
body { margin:0; font-family:"Segoe UI",system-ui,sans-serif; background:var(--bg); color:var(--ink); }
a { color:var(--blue); text-decoration:none; }
button, input, select, textarea { font:inherit; }
.top { height:64px; background:#fff; border-bottom:1px solid var(--line); display:flex; align-items:center; justify-content:space-between; padding:0 20px; position:sticky; top:0; z-index:20; }
.brand { display:flex; align-items:center; gap:12px; }
.logo { width:36px; height:36px; border-radius:10px; background:var(--blue); color:#fff; display:grid; place-items:center; font-weight:700; }
.brand strong { display:block; font-size:15px; }
.brand span, .who small { color:var(--muted); font-size:12px; }
.who { display:flex; align-items:center; gap:10px; text-align:right; }
.avatar { width:36px; height:36px; border-radius:50%; background:#dbeafe; color:#1d4ed8; display:grid; place-items:center; font-weight:700; }
.menu-btn { display:none; border:1px solid var(--line); background:#fff; border-radius:8px; padding:6px 10px; }
.shell { display:grid; grid-template-columns:240px 1fr; min-height:calc(100vh - 64px); }
.side { background:#fff; border-right:1px solid var(--line); padding:18px 14px; display:flex; flex-direction:column; }
.side p { margin:0 0 8px; font-size:11px; letter-spacing:.08em; color:var(--muted); }
.side a { display:block; padding:10px 12px; border-radius:10px; color:var(--ink); margin-bottom:4px; }
.side a.on { background:var(--blue-soft); color:var(--blue); font-weight:600; }
.privacy { margin-top:auto; font-size:12px; color:var(--muted); line-height:1.45; }
.main { padding:28px; max-width:1080px; }
.head { display:flex; justify-content:space-between; gap:16px; align-items:flex-start; margin-bottom:18px; }
h1 { margin:0 0 6px; font-size:28px; font-weight:650; }
.sub { margin:0; color:var(--muted); }
.btn { display:inline-flex; align-items:center; justify-content:center; border-radius:10px; border:1px solid var(--line); background:#fff; color:var(--ink); padding:10px 14px; cursor:pointer; }
.btn-primary { background:var(--blue); border-color:var(--blue); color:#fff; }
.btn[disabled] { opacity:.6; cursor:default; }
.kpis { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-bottom:18px; }
.card { background:var(--card); border:1px solid var(--line); border-radius:16px; box-shadow:var(--shadow); }
.card-b { padding:18px; }
.kpi .label { color:var(--muted); font-size:13px; }
.kpi .value { font-size:28px; font-weight:700; margin-top:6px; }
.context { display:flex; justify-content:space-between; gap:12px; margin-bottom:16px; }
.context strong { font-size:16px; }
table { width:100%; border-collapse:collapse; }
th { text-align:left; font-size:12px; letter-spacing:.04em; color:var(--muted); padding:10px 12px; border-bottom:1px solid var(--line); }
td { padding:12px; border-bottom:1px solid var(--line); vertical-align:top; }
.pill { display:inline-block; border-radius:999px; padding:3px 8px; font-size:12px; background:#eef2ff; color:#3730a3; }
.pill-progress { background:#fef3c7; color:#92400e; }
.pill-wait { background:#ffedd5; color:#9a3412; }
.pill-done { background:#dcfce7; color:#166534; }
.pill-closed { background:#f3f4f6; color:#4b5563; }
.filters { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px; }
.input, .select, .textarea { width:100%; border:1px solid var(--line); border-radius:10px; padding:10px 12px; background:#fff; }
.field { margin-bottom:14px; }
.field label { display:block; font-weight:600; margin-bottom:6px; }
.cards { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
.choice { border:1px solid var(--line); border-radius:12px; padding:12px; cursor:pointer; }
.choice input { margin-right:8px; }
.choice.on { border-color:var(--blue); background:var(--blue-soft); }
.pills { display:flex; gap:8px; flex-wrap:wrap; }
.drop { border:1px dashed #cbd5e1; border-radius:14px; padding:22px; text-align:center; color:var(--muted); background:#f8fafc; cursor:pointer; }
.file-row { display:flex; justify-content:space-between; gap:8px; padding:8px 0; border-bottom:1px solid var(--line); font-size:14px; }
.actions { display:flex; justify-content:flex-end; gap:8px; margin-top:8px; }
.banner { border-radius:12px; padding:12px 14px; margin-bottom:14px; }
.banner.bad { background:#fef2f2; color:#991b1b; }
.banner.ok { background:#eff6ff; color:#1e3a8a; }
.banner.wait { background:#fff7ed; color:#9a3412; }
.success { text-align:center; padding:28px 18px; }
.check { width:56px; height:56px; border-radius:50%; background:#dcfce7; color:#166534; display:grid; place-items:center; margin:0 auto 12px; font-size:28px; }
.bubble { border:1px solid var(--line); border-radius:14px; padding:12px 14px; margin-bottom:10px; background:#fff; }
.bubble.you { background:#f8fafc; }
.bubble .meta { font-size:12px; color:var(--muted); margin-bottom:6px; }
.help-item { padding:10px 0; border-top:1px solid var(--line); }
.pages { display:flex; gap:8px; margin-top:12px; }
@media (max-width: 900px) {
  .menu-btn { display:inline-flex; }
  .top { padding:0 12px; }
  .brand { gap:8px; min-width:0; }
  .brand span, .who-name { display:none; }
  .brand strong { white-space:nowrap; }
  .shell { grid-template-columns:1fr; }
  .side { display:none; position:fixed; z-index:30; inset:64px auto 0 0; width:260px; box-shadow:var(--shadow); }
  body.nav-open .side { display:flex; }
  .kpis, .cards, .context, .head { grid-template-columns:1fr; display:block; }
  .main { padding:16px; }
  .table-wrap { overflow-x:auto; }
}
</style>
</head>
<body>
<header class="top">
  <div class="brand">
    <button type="button" class="menu-btn" id="navToggle">Menu</button>
    <div class="logo">E</div>
    <div>
      <strong>E-Factor Support</strong>
      <span><?= $esc($productName !== '' ? $productName : 'Customer') ?></span>
    </div>
  </div>
  <div class="who">
    <div class="who-name">
      <strong><?= $esc($person) ?></strong><br>
      <small><?= $esc($company) ?></small>
    </div>
    <div class="avatar"><?= $esc($initial !== '' ? $initial : 'C') ?></div>
  </div>
</header>
<div class="shell">
  <aside class="side">
    <p>SUPPORT</p>
    <?php foreach ($nav as $key => $item): ?>
      <a class="<?= $active === $key ? 'on' : '' ?>" href="<?= $esc($item[1]) ?>"><?= $esc($item[0]) ?></a>
    <?php endforeach; ?>
    <div class="privacy">Only customer-visible replies and attachments are shown here. Internal notes and staff discussions remain private.</div>
  </aside>
  <main class="main">
    <?php if ($note !== ''): ?>
      <div class="banner <?= $isError ? 'bad' : 'ok' ?>"><?= $esc($note) ?></div>
    <?php endif; ?>
    <?php if ($screen === 'overview'): ?>
      <div class="head">
        <div>
          <h1>Support overview</h1>
          <p class="sub">Track your support requests for <?= $esc($company !== '' ? $company : $productName) ?>.</p>
        </div>
        <a class="btn btn-primary" href="<?= $esc($href('ticket')) ?>">+ Create Ticket</a>
      </div>
      <div class="card context"><div class="card-b">
        <div class="sub">Support for</div>
        <strong><?= $esc($productName) ?></strong>
        <div class="sub">Order <?= $esc($page['order']) ?><?= $purchasedLabel !== '' ? ' · Purchased ' . $esc($purchasedLabel) : '' ?> · <?= $esc($person) ?></div>
      </div></div>
      <div class="kpis">
        <div class="card kpi"><div class="card-b"><div class="label">Open</div><div class="value"><?= (int) $openCount ?></div></div></div>
        <div class="card kpi"><div class="card-b"><div class="label">Waiting for You</div><div class="value"><?= (int) $waitCount ?></div></div></div>
        <div class="card kpi"><div class="card-b"><div class="label">Resolved</div><div class="value"><?= (int) $resolvedCount ?></div></div></div>
        <div class="card kpi"><div class="card-b"><div class="label">Total Tickets</div><div class="value"><?= count($tickets) ?></div></div></div>
      </div>
      <div class="card"><div class="card-b">
        <div class="head"><div><h2 style="margin:0">Recent Tickets</h2></div><a href="<?= $esc($href('tickets')) ?>">View All</a></div>
        <?php if (!$tickets): ?>
          <p class="sub">No tickets yet for this purchase.</p>
        <?php else: ?>
          <div class="table-wrap"><table>
            <thead><tr><th>TICKET</th><th>SUBJECT</th><th>PRODUCT</th><th>PRIORITY</th><th>STATUS</th><th>UPDATED</th></tr></thead>
            <tbody>
            <?php foreach (array_slice($tickets, 0, 6) as $ticket): ?>
              <tr>
                <td><a href="<?= $esc($href('thread', array('ref' => $ticket['ref']))) ?>"><?= $esc($ticket['ref']) ?></a></td>
                <td><?= $esc($ticket['subject'] !== '' ? $ticket['subject'] : 'Support request') ?></td>
                <td><?= $esc($ticket['product']) ?></td>
                <td><?= $esc($ticket['priority']) ?></td>
                <td><?= $pill($ticket['status_key']) ?></td>
                <td>Updated <?= $esc($ago($ticket['updated'])) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table></div>
        <?php endif; ?>
      </div></div>
    <?php elseif ($screen === 'tickets'): ?>
      <?php
        $filtered = array();
        $q = strtolower(trim((string) ($query['q'] ?? '')));
        $statusFilter = (string) ($query['status'] ?? '');
        $productFilter = (string) ($query['product'] ?? '');
        foreach ($tickets as $ticket) {
            $blob = strtolower($ticket['ref'] . ' ' . $ticket['subject'] . ' ' . $ticket['product']);
            if ($q !== '' && strpos($blob, $q) === false) {
                continue;
            }
            if ($statusFilter !== '' && (string) $ticket['status_key'] !== $statusFilter) {
                continue;
            }
            if ($productFilter !== '' && (string) $ticket['product'] !== $productFilter) {
                continue;
            }
            $filtered[] = $ticket;
        }
        $perPage = 8;
        $pageNo = max(1, (int) ($query['page'] ?? 1));
        $pages = max(1, (int) ceil(count($filtered) / $perPage));
        if ($pageNo > $pages) {
            $pageNo = $pages;
        }
        $slice = array_slice($filtered, ($pageNo - 1) * $perPage, $perPage);
        $productOptions = array();
        foreach ($tickets as $ticket) {
            if ($ticket['product'] !== '') {
                $productOptions[$ticket['product']] = $ticket['product'];
            }
        }
      ?>
      <div class="head">
        <div>
          <h1>Tickets</h1>
          <p class="sub">Search and track your support requests.</p>
        </div>
        <a class="btn btn-primary" href="<?= $esc($href('ticket')) ?>">+ Create Ticket</a>
      </div>
      <form class="filters" method="get" action="<?= $esc($base) ?>">
        <input type="hidden" name="view" value="tickets">
        <input class="input" style="flex:1 1 280px; width:auto; min-width:240px" name="q" value="<?= $esc($query['q'] ?? '') ?>" placeholder="Search ticket number, subject or issue">
        <select class="select" style="max-width:180px" name="status">
          <option value="">Status</option>
          <?php foreach (array('new' => 'New', 'open' => 'Open', 'in_progress' => 'In Progress', 'pending_customer' => 'Waiting for you', 'resolved' => 'Resolved', 'closed' => 'Closed') as $key => $label): ?>
            <option value="<?= $esc($key) ?>"<?= ($query['status'] ?? '') === $key ? ' selected' : '' ?>><?= $esc($label) ?></option>
          <?php endforeach; ?>
        </select>
        <select class="select" style="max-width:220px" name="product">
          <option value="">Product</option>
          <?php foreach ($productOptions as $option): ?>
            <option<?= ($query['product'] ?? '') === $option ? ' selected' : '' ?>><?= $esc($option) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn" type="submit">Filter</button>
      </form>
      <div class="card"><div class="card-b table-wrap">
          <table>
            <thead><tr><th>TICKET</th><th>SUBJECT</th><th>PRODUCT</th><th>PRIORITY</th><th>STATUS</th><th>UPDATED</th></tr></thead>
            <tbody>
            <?php if (!$slice): ?>
              <tr><td colspan="6">No tickets match this view.</td></tr>
            <?php endif; ?>
            <?php foreach ($slice as $ticket): ?>
              <tr>
                <td><a href="<?= $esc($href('thread', array('ref' => $ticket['ref']))) ?>"><?= $esc($ticket['ref']) ?></a></td>
                <td><?= $esc($ticket['subject'] !== '' ? $ticket['subject'] : 'Support request') ?></td>
                <td><?= $esc($ticket['product']) ?></td>
                <td><?= $esc($ticket['priority']) ?></td>
                <td><?= $pill($ticket['status_key']) ?></td>
                <td><?= $esc($ago($ticket['updated'])) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          <div class="pages">
            <?php for ($i = 1; $i <= $pages; $i++): ?>
              <a class="btn<?= $i === $pageNo ? ' btn-primary' : '' ?>" href="<?= $esc($href('tickets', array('q' => $query['q'] ?? '', 'status' => $query['status'] ?? '', 'product' => $query['product'] ?? '', 'page' => $i))) ?>"><?= $i ?></a>
            <?php endfor; ?>
          </div>
      </div></div>
    <?php elseif ($screen === 'create'): ?>
      <div class="head">
        <div>
          <h1>Create support ticket</h1>
          <p class="sub">Tell us what happened and which E-Factor product is affected.</p>
        </div>
      </div>
      <div class="card context"><div class="card-b">
        <div class="sub">Support for</div>
        <strong><?= $esc($productName) ?></strong>
        <div class="sub">Order: <?= $esc($page['order']) ?><?= $purchasedLabel !== '' ? ' · Purchased: ' . $esc($purchasedLabel) : '' ?><br>Customer: <?= $esc($person) ?></div>
      </div></div>
      <form class="card" id="ticketForm" method="post" enctype="multipart/form-data" action="<?= $esc($base) ?>/ticket">
        <div class="card-b">
          <input type="hidden" name="submission_id" value="">
          <div class="field">
            <label>Product / Module</label>
            <?php if (!$products): ?>
              <p class="sub">No purchased product is entitled for support on this link.</p>
            <?php else: ?>
              <select class="select" name="product" required>
                <?php foreach ($products as $option): ?>
                  <option<?= $option === $productName ? ' selected' : '' ?>><?= $esc($option) ?></option>
                <?php endforeach; ?>
              </select>
            <?php endif; ?>
          </div>
          <div class="field">
            <label>Category</label>
            <div class="cards" id="categories">
              <?php $first = true; foreach ($categories as $label => $hint): ?>
                <label class="choice<?= $first ? ' on' : '' ?>"><input type="radio" name="category" value="<?= $esc($label) ?>"<?= $first ? ' checked' : '' ?>> <strong><?= $esc($label) ?></strong><div class="sub"><?= $esc($hint) ?></div></label>
              <?php $first = false; endforeach; ?>
            </div>
          </div>
          <div class="field">
            <label>Priority</label>
            <div class="pills" id="priorities">
              <?php foreach ($priorities as $priority): ?>
                <label class="choice<?= $priority === 'Medium' ? ' on' : '' ?>"><input type="radio" name="priority" value="<?= $esc($priority) ?>"<?= $priority === 'Medium' ? ' checked' : '' ?>> <?= $esc($priority) ?></label>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="field">
            <label>Subject</label>
            <input class="input" name="subject" maxlength="180" required placeholder="Short summary of the issue">
          </div>
          <div class="field">
            <label>Describe the issue</label>
            <textarea class="textarea" id="description" name="description" rows="6" maxlength="4000" required placeholder="What happened? What did you expect? Add steps to reproduce if possible."></textarea>
            <div class="sub" id="count">0 / 4000</div>
          </div>
          <div class="field">
            <label>Screenshots / files</label>
            <div class="drop" id="drop">Click to upload or drag and drop<br><span class="sub">Up to 5 files. Maximum 10 MB per file. JPG, PNG, WEBP, GIF, PDF, TXT, LOG, CSV.</span></div>
            <input id="files" type="file" name="attachments[]" multiple accept="<?= $esc($accept) ?>" hidden>
            <div id="fileList"></div>
          </div>
          <div class="actions">
            <a class="btn" href="<?= $esc($href('overview')) ?>">Cancel</a>
            <button class="btn btn-primary" id="submitTicket" type="submit"<?= $products ? '' : ' disabled' ?>>Submit Ticket</button>
          </div>
        </div>
      </form>
    <?php elseif ($screen === 'created'): ?>
      <div class="card"><div class="card-b success">
        <div class="check">✓</div>
        <h1><?= !empty($page['replayed']) ? 'This request was already received' : 'Your support ticket has been created' ?></h1>
        <p class="sub">We have received your request and our team will get back to you shortly.</p>
        <?php if ($thread): ?>
          <p><strong>Ticket Number</strong><br><?= $esc($thread['ref']) ?></p>
          <p><strong>Product</strong><br><?= $esc($thread['product']) ?></p>
          <p><strong>Status</strong><br><?= $pill($thread['status_key']) ?></p>
          <p><strong>Created</strong><br><?= $esc($ago($thread['created'])) ?></p>
          <div class="actions" style="justify-content:center">
            <a class="btn btn-primary" href="<?= $esc($href('thread', array('ref' => $thread['ref']))) ?>">View Ticket</a>
            <a class="btn" href="<?= $esc($href('tickets')) ?>">View My Tickets</a>
            <a class="btn" href="<?= $esc($href('ticket')) ?>">Raise Another Ticket</a>
          </div>
        <?php else: ?>
          <p><?= $esc($threadError !== '' ? $threadError : 'The ticket was saved.') ?></p>
          <a class="btn" href="<?= $esc($href('tickets')) ?>">View My Tickets</a>
        <?php endif; ?>
      </div></div>
    <?php elseif ($screen === 'thread'): ?>
      <?php if (!$thread): ?>
        <div class="card"><div class="card-b"><p><?= $esc($threadError !== '' ? $threadError : 'That ticket is not available on this link.') ?></p></div></div>
      <?php else: ?>
        <div class="head">
          <div>
            <h1><?= $esc($thread['ref']) ?></h1>
            <p class="sub"><?= $esc($thread['subject'] !== '' ? $thread['subject'] : 'Support request') ?></p>
          </div>
          <div><?= $pill($thread['status_key']) ?></div>
        </div>
        <div class="card" style="margin-bottom:14px"><div class="card-b sub">
          Priority <?= $esc($thread['priority'] ?: '—') ?> · Product <?= $esc($thread['product']) ?> · Created <?= $esc($ago($thread['created'])) ?>
        </div></div>
        <?php if (($thread['status_key'] ?? '') === 'pending_customer'): ?>
          <div class="banner wait"><strong>Action required</strong><br>Our support team is waiting for your response. <a href="#reply">Reply</a></div>
        <?php endif; ?>
        <div class="card" style="margin-bottom:14px"><div class="card-b">
          <h2 style="margin-top:0">Conversation</h2>
          <?php if (!$thread['comments']): ?>
            <p class="sub">No customer-visible messages yet.</p>
          <?php endif; ?>
          <?php foreach ($thread['comments'] as $comment): ?>
            <div class="bubble <?= $comment['by'] === 'You' ? 'you' : '' ?>">
              <div class="meta"><?= $esc($comment['by'] === 'You' ? 'You' : 'E-Factor Support') ?> · <?= $esc($ago($comment['at'])) ?></div>
              <?= nl2br($esc($comment['body'])) ?>
            </div>
          <?php endforeach; ?>
          <?php foreach ($thread['attachments'] as $file): ?>
            <p><a href="<?= $esc($base . '/attachment/' . (int) $file['id'] . '?ref=' . rawurlencode($thread['ref'])) ?>"><?= $esc($file['name']) ?></a> · <?= $esc($file['size']) ?></p>
          <?php endforeach; ?>
        </div></div>
        <?php if (in_array($thread['status_key'], array('resolved', 'closed'), true)): ?>
          <div class="card" style="margin-bottom:14px"><div class="card-b">
            <h2 style="margin-top:0">Resolution</h2>
            <p><?= nl2br($esc($thread['resolution'] !== '' ? $thread['resolution'] : 'The support team marked this request resolved.')) ?></p>
            <p class="sub">A reply reopens this ticket with the support team.</p>
            <h3>Rate this support</h3>
            <form method="post" action="<?= $esc($base) ?>/feedback?kind=support" id="csatForm">
              <input type="hidden" name="kind" value="support">
              <input type="hidden" name="ticket" value="<?= $esc($thread['ref']) ?>">
              <input type="hidden" name="response_time" id="scoreResponse" value="">
              <input type="hidden" name="communication" id="scoreCommunication" value="">
              <input type="hidden" name="resolution_quality" id="scoreQuality" value="">
              <input type="hidden" name="resolution_time" id="scoreTime" value="">
              <input type="hidden" name="overall" id="scoreOverall" value="">
              <div id="stars" style="font-size:28px;cursor:pointer;color:#d1d5db">★★★★★</div>
              <div class="field" style="margin-top:10px"><textarea class="textarea" name="comment" rows="3" placeholder="Tell us about your experience"></textarea></div>
              <button class="btn btn-primary" type="submit">Submit Feedback</button>
            </form>
          </div></div>
        <?php endif; ?>
        <form class="card" id="reply" method="post" enctype="multipart/form-data" action="<?= $esc($base) ?>/reply">
          <div class="card-b">
            <h2 style="margin-top:0"><?= in_array($thread['status_key'], array('resolved', 'closed'), true) ? 'Reply to reopen' : 'Reply to support' ?></h2>
            <input type="hidden" name="ref" value="<?= $esc($thread['ref']) ?>">
            <div class="field"><textarea class="textarea" name="body" rows="4" required placeholder="Write your reply"></textarea></div>
            <div class="field"><input type="file" name="attachments[]" multiple accept="<?= $esc($accept) ?>"></div>
            <button class="btn btn-primary" type="submit">Send Reply</button>
          </div>
        </form>
      <?php endif; ?>
    <?php elseif ($screen === 'help'): ?>
      <div class="head"><div><h1>Help Center</h1><p class="sub">Help for the product on this purchase.</p></div></div>
      <div class="field"><input class="input" id="helpSearch" placeholder="Search help"></div>
      <?php
        $groups = array(
            'Getting Started' => array('Product Setup'),
            'Installation & Setup' => array('Installation', 'Service / AMC'),
            'Troubleshooting' => array('Troubleshooting'),
            'Orders & Billing' => array('Delivery', 'Invoice', 'Payment'),
            'Warranty' => array('Warranty', 'Returns'),
        );
        $used = array();
        $faqs = $page['faqs'] ?? array();
        $renderGroup = static function ($title, $items) use ($esc) {
            echo '<div class="card" style="margin-bottom:12px" data-help-group><div class="card-b"><h2 style="margin-top:0">' . $esc($title) . '</h2>';
            if (!$items) {
                echo '<p class="sub">Nothing published in this section yet.</p>';
            }
            foreach ($items as $faq) {
                echo '<div class="help-item" data-help="' . $esc(strtolower($faq['question'] . ' ' . $faq['answer'])) . '"><strong>' . $esc($faq['question']) . '</strong><p class="sub">' . $esc($faq['answer']) . '</p></div>';
            }
            echo '</div></div>';
        };
        foreach ($groups as $title => $names) {
            $items = array();
            foreach ($faqs as $faq) {
                if (in_array((string) ($faq['category'] ?? ''), $names, true)) {
                    $items[] = $faq;
                    $used[(string) $faq['question']] = true;
                }
            }
            $renderGroup($title, $items);
        }
        $rest = array();
        foreach ($faqs as $faq) {
            if (empty($used[(string) $faq['question']])) {
                $rest[] = $faq;
            }
        }
        $renderGroup('FAQs', $rest);
      ?>
    <?php elseif ($screen === 'feedback'): ?>
      <div class="card"><div class="card-b">
        <h1>Rate this support</h1>
        <form method="post" action="<?= $esc($base) ?>/feedback?kind=support" id="csatForm">
          <input type="hidden" name="kind" value="support">
          <input type="hidden" name="ticket" value="<?= $esc($query['ticket'] ?? '') ?>">
          <input type="hidden" name="response_time" id="scoreResponse" value="">
          <input type="hidden" name="communication" id="scoreCommunication" value="">
          <input type="hidden" name="resolution_quality" id="scoreQuality" value="">
          <input type="hidden" name="resolution_time" id="scoreTime" value="">
          <input type="hidden" name="overall" id="scoreOverall" value="">
          <div id="stars" style="font-size:28px;cursor:pointer;color:#d1d5db">★★★★★</div>
          <div class="field" style="margin-top:10px"><textarea class="textarea" name="comment" rows="3" placeholder="Tell us about your experience"></textarea></div>
          <button class="btn btn-primary" type="submit">Submit Feedback</button>
        </form>
      </div></div>
    <?php elseif ($screen === 'done'): ?>
      <div class="card"><div class="card-b success"><div class="check">✓</div><h1>Saved</h1><p class="sub"><?= $esc($note !== '' ? $note : 'Your update was recorded.') ?></p><a class="btn" href="<?= $esc($href('overview')) ?>">Back to overview</a></div></div>
    <?php else: ?>
      <div class="card"><div class="card-b">
        <h1><?= $esc($screen === 'question' ? 'Ask a question' : 'Raise a complaint') ?></h1>
        <form method="post" action="<?= $esc($base . '/' . ($screen === 'question' ? 'question' : 'complaint')) ?>">
          <div class="field"><label>Topic</label><input class="input" name="category" value="<?= $esc($screen === 'question' ? 'Other' : 'Other Complaint') ?>"></div>
          <div class="field"><textarea class="textarea" name="body" rows="5" required placeholder="Describe what you need"></textarea></div>
          <button class="btn btn-primary" type="submit"><?= $esc($screen === 'question' ? 'Send question' : 'Create support ticket') ?></button>
        </form>
      </div></div>
    <?php endif; ?>
  </main>
</div>
<script>
document.getElementById("navToggle") && document.getElementById("navToggle").addEventListener("click", function () {
  document.body.classList.toggle("nav-open");
});
document.querySelectorAll("#categories .choice, #priorities .choice").forEach(function (label) {
  label.addEventListener("click", function () {
    var group = label.parentNode;
    group.querySelectorAll(".choice").forEach(function (item) { item.classList.remove("on"); });
    label.classList.add("on");
  });
});
var description = document.getElementById("description");
var count = document.getElementById("count");
if (description && count) {
  var paint = function () { count.textContent = description.value.length + " / 4000"; };
  description.addEventListener("input", paint);
  paint();
}
var form = document.getElementById("ticketForm");
if (form) {
  form.addEventListener("submit", function () {
    var field = form.querySelector("[name=submission_id]");
    if (field && !field.value) field.value = "help-" + Date.now();
    var button = document.getElementById("submitTicket");
    if (button) { button.disabled = true; button.textContent = "Submitting…"; }
  });
}
var drop = document.getElementById("drop");
var files = document.getElementById("files");
var fileList = document.getElementById("fileList");
function paintFiles() {
  if (!files || !fileList) return;
  fileList.innerHTML = "";
  Array.prototype.forEach.call(files.files, function (file, index) {
    var row = document.createElement("div");
    row.className = "file-row";
    var size = file.size > 1048576 ? (file.size / 1048576).toFixed(1) + " MB" : Math.ceil(file.size / 1024) + " KB";
    row.innerHTML = "<span></span><button type='button' class='btn'>Remove</button>";
    row.querySelector("span").textContent = file.name + " · " + size;
    row.querySelector("button").addEventListener("click", function () {
      var next = new DataTransfer();
      Array.prototype.forEach.call(files.files, function (item, itemIndex) {
        if (itemIndex !== index) next.items.add(item);
      });
      files.files = next.files;
      paintFiles();
    });
    fileList.appendChild(row);
  });
}
if (drop && files) {
  drop.addEventListener("click", function () { files.click(); });
  files.addEventListener("change", paintFiles);
  ["dragover", "drop"].forEach(function (name) {
    drop.addEventListener(name, function (event) {
      event.preventDefault();
      if (name === "drop" && event.dataTransfer) {
        files.files = event.dataTransfer.files;
        paintFiles();
      }
    });
  });
}
var stars = document.getElementById("stars");
if (stars) {
  stars.addEventListener("click", function (event) {
    var box = stars.getBoundingClientRect();
    var score = Math.min(5, Math.max(1, Math.ceil((event.clientX - box.left) / (box.width / 5))));
    ["scoreResponse", "scoreCommunication", "scoreQuality", "scoreTime", "scoreOverall"].forEach(function (id) {
      var field = document.getElementById(id);
      if (field) field.value = String(score);
    });
    stars.textContent = "★★★★★".slice(0, score) + "☆☆☆☆☆".slice(0, 5 - score);
    stars.style.color = "#f59e0b";
  });
  var csat = document.getElementById("csatForm");
  if (csat) csat.addEventListener("submit", function (event) {
    if (!document.getElementById("scoreOverall").value) {
      event.preventDefault();
      stars.insertAdjacentHTML("afterend", "<p class='sub'>Choose a star rating first.</p>");
    }
  });
}
var helpSearch = document.getElementById("helpSearch");
if (helpSearch) helpSearch.addEventListener("input", function () {
  var q = helpSearch.value.toLowerCase();
  document.querySelectorAll("[data-help]").forEach(function (item) {
    item.style.display = !q || item.getAttribute("data-help").indexOf(q) >= 0 ? "" : "none";
  });
});
document.querySelectorAll("form[action*='/reply']").forEach(function (replyForm) {
  replyForm.addEventListener("submit", function () {
    var button = replyForm.querySelector("button[type=submit]");
    if (button) { button.disabled = true; button.textContent = "Sending…"; }
  });
});
</script>
</body>
</html>
