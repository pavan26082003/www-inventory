<?php
require_once __DIR__ . '/_helpers.php';
$kpis = \App\Models\Sales\SalesDemoCatalog::kpis();
$pipeline = \App\Models\Sales\SalesDemoCatalog::pipeline();
$trend = \App\Models\Sales\SalesDemoCatalog::revenueTrend();
$deals = array_slice(\App\Models\Sales\SalesDemoCatalog::deals(), 0, 5);
$activities = array_slice(\App\Models\Sales\SalesDemoCatalog::activities(), 0, 5);
$owners = \App\Models\Sales\SalesDemoCatalog::owners();
$timeline = \App\Models\Sales\SalesDemoCatalog::timeline();
$hour = (int) date('G');
$hello = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$name = trim((string) ($appusername ?? 'there'));
$first = explode(' ', $name)[0];
?>
<section class="crm-page" data-crm-module="dashboard">
  <div class="crm-hero">
    <div>
      <div class="crm-kicker"><span class="crm-live"><i></i> Live workspace</span></div>
      <h1><?= sales_e($hello . ', ' . $first); ?>.</h1>
      <p>Pipeline, forecast and follow-ups for the current month — designed like Zoho CRM, kept as clean as Google Workspace.</p>
      <div class="crm-hero-actions">
        <a href="#leads" class="crm-btn"><i data-lucide="user-plus"></i> New lead</a>
        <a href="#deals" class="crm-btn-ghost"><i data-lucide="kanban"></i> Open pipeline</a>
        <a href="#reports" class="crm-btn-soft"><i data-lucide="bar-chart-3"></i> Reports</a>
      </div>
    </div>
    <div class="crm-hero-side">
      <div class="crm-mini-stat"><span>Quota this quarter</span><strong>₹6.4 Cr</strong></div>
      <div class="crm-mini-stat"><span>Committed forecast</span><strong>₹4.9 Cr · 77%</strong></div>
      <div class="crm-mini-stat"><span>Activities due today</span><strong>7 open</strong></div>
    </div>
  </div>

  <div class="crm-kpis">
    <?php foreach ($kpis as $kpi): ?>
      <article class="crm-card crm-kpi">
        <div class="crm-kpi-top">
          <span class="crm-kpi-icon"><i data-lucide="<?= sales_e($kpi['icon']); ?>"></i></span>
          <span class="crm-delta"><?= sales_e($kpi['delta']); ?></span>
        </div>
        <b><?= sales_e($kpi['value']); ?></b>
        <em><?= sales_e($kpi['label']); ?> · <?= sales_e($kpi['hint']); ?></em>
      </article>
    <?php endforeach; ?>
  </div>

  <div class="crm-grid-2">
    <article class="crm-card">
      <div class="crm-card-h"><h3>Pipeline funnel</h3><span>Open + won</span></div>
      <div class="crm-funnel">
        <?php foreach ($pipeline as $row): ?>
          <div class="crm-funnel-row">
            <small><?= sales_e($row['stage']); ?></small>
            <div class="crm-bar"><i style="width:<?= (int) $row['value']; ?>%"></i></div>
            <small><?= sales_e($row['amount']); ?></small>
          </div>
        <?php endforeach; ?>
      </div>
    </article>
    <article class="crm-card">
      <div class="crm-card-h"><h3>Won revenue</h3><span>Last 6 months</span></div>
      <div class="crm-trend">
        <?php foreach ($trend as $col): ?>
          <div class="crm-trend-col">
            <i style="height:<?= (int) $col['value']; ?>%"></i>
            <span><?= sales_e($col['label']); ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </article>
  </div>

  <div class="crm-grid-3">
    <article class="crm-card">
      <div class="crm-card-h"><h3>Deals closing soon</h3><a href="#deals">View all</a></div>
      <div class="crm-list">
        <?php foreach ($deals as $deal): ?>
          <div class="crm-list-item" data-crm-row <?= sales_row_attrs($deal); ?>>
            <span class="crm-avatar t-<?= sales_e(sales_tone($deal['name'])); ?>"><?= sales_e(sales_initials($deal['company'])); ?></span>
            <div><strong><?= sales_e($deal['name']); ?></strong><span><?= sales_e($deal['company'] . ' · ' . $deal['stage']); ?></span></div>
            <b><?= sales_e($deal['amount']); ?></b>
          </div>
        <?php endforeach; ?>
      </div>
    </article>
    <article class="crm-card">
      <div class="crm-card-h"><h3>Today's activities</h3><a href="#activities">Open</a></div>
      <div class="crm-list">
        <?php foreach ($activities as $item): ?>
          <div class="crm-list-item" data-crm-row <?= sales_row_attrs($item); ?>>
            <span class="crm-badge" data-s="<?= sales_e(strtolower($item['stage'])); ?>"><?= sales_e($item['type']); ?></span>
            <div><strong><?= sales_e($item['name']); ?></strong><span><?= sales_e($item['due'] . ' · ' . $item['owner']); ?></span></div>
          </div>
        <?php endforeach; ?>
      </div>
    </article>
    <article class="crm-card">
      <div class="crm-card-h"><h3>Team leaderboard</h3><span>This month</span></div>
      <div class="crm-list">
        <?php
        $won = array('₹1.12 Cr', '₹86 L', '₹54 L', '₹41 L', '₹28 L');
        foreach ($owners as $idx => $owner):
        ?>
          <div class="crm-list-item">
            <span class="crm-avatar t-<?= sales_e($owner['tone']); ?>"><?= sales_e($owner['initials']); ?></span>
            <div><strong><?= sales_e($owner['name']); ?></strong><span><?= sales_e($owner['role']); ?></span></div>
            <b><?= sales_e($won[$idx] ?? '₹0'); ?></b>
          </div>
        <?php endforeach; ?>
      </div>
    </article>
  </div>

  <article class="crm-card">
    <div class="crm-card-h"><h3>Timeline</h3><span>Workspace activity</span></div>
    <div class="crm-list">
      <?php foreach ($timeline as $item): ?>
        <div class="crm-feed-item">
          <span class="crm-avatar t-<?= sales_e($item['tone']); ?>">•</span>
          <div><strong><?= sales_e($item['title']); ?></strong><span><?= sales_e($item['meta']); ?></span></div>
          <span><?= sales_e($item['time']); ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </article>
</section>
