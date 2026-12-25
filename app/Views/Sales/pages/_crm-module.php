<?php
require_once __DIR__ . '/_helpers.php';

$crm = (isset($crm) && is_array($crm)) ? $crm : array();
$key = (string) ($crm['key'] ?? 'module');
$title = (string) ($crm['title'] ?? 'Module');
$subtitle = (string) ($crm['subtitle'] ?? '');
$icon = (string) ($crm['icon'] ?? 'layers');
$create = (string) ($crm['create'] ?? $title);
$tabs = (isset($crm['tabs']) && is_array($crm['tabs'])) ? $crm['tabs'] : array('all' => 'All');
$columns = (isset($crm['columns']) && is_array($crm['columns'])) ? $crm['columns'] : array();
$rows = (isset($crm['rows']) && is_array($crm['rows'])) ? $crm['rows'] : array();
$kpis = (isset($crm['kpis']) && is_array($crm['kpis'])) ? $crm['kpis'] : array();
$kanbanOn = !empty($crm['kanban']);
$stages = (isset($crm['kanban_stages']) && is_array($crm['kanban_stages'])) ? $crm['kanban_stages'] : array();
$defaultView = (string) ($crm['default_view'] ?? 'list');
?>
<section class="crm-page" data-crm-module="<?= sales_e($key); ?>">
  <div class="crm-head">
    <div>
      <div class="crm-kicker"><?= sales_e($title); ?></div>
      <h1><?= sales_e($title); ?></h1>
      <p><?= sales_e($subtitle); ?></p>
    </div>
    <div class="crm-head-actions">
      <button type="button" class="crm-btn-ghost"><i data-lucide="upload"></i> Import</button>
      <button type="button" class="crm-btn" data-crm-create="<?= sales_e($create); ?>"><i data-lucide="plus"></i> Create <?= sales_e($create); ?></button>
    </div>
  </div>

  <?php if ($kpis): ?>
    <div class="crm-kpis" style="grid-template-columns: repeat(<?= (int) min(4, count($kpis)); ?>, minmax(0,1fr))">
      <?php foreach ($kpis as $kpi): ?>
        <article class="crm-card crm-kpi">
          <div class="crm-kpi-top">
            <span class="crm-kpi-icon"><i data-lucide="<?= sales_e($kpi['icon'] ?? $icon); ?>"></i></span>
            <?php if (!empty($kpi['delta'])): ?>
              <span class="crm-delta<?= empty($kpi['up']) ? ' is-down' : ''; ?>"><?= sales_e($kpi['delta']); ?></span>
            <?php endif; ?>
          </div>
          <b><?= sales_e($kpi['value'] ?? '—'); ?></b>
          <em><?= sales_e($kpi['label'] ?? ''); ?></em>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="crm-toolbar">
    <div class="crm-tabs">
      <?php $i = 0; foreach ($tabs as $tabKey => $tabLabel): ?>
        <button type="button" data-crm-tab="<?= sales_e($tabKey); ?>" class="<?= $i === 0 ? 'is-active' : ''; ?>"><?= sales_e($tabLabel); ?></button>
      <?php $i++; endforeach; ?>
    </div>
    <div class="crm-toolbar-right">
      <label class="crm-search-mini">
        <i data-lucide="search"></i>
        <input type="search" placeholder="Search <?= sales_e(strtolower($title)); ?>…" data-crm-search>
      </label>
      <div class="crm-seg">
        <button type="button" data-crm-view="list" class="<?= $defaultView === 'list' ? 'is-active' : ''; ?>"><i data-lucide="list"></i></button>
        <?php if ($kanbanOn): ?>
          <button type="button" data-crm-view="kanban" class="<?= $defaultView === 'kanban' ? 'is-active' : ''; ?>"><i data-lucide="columns-3"></i></button>
        <?php endif; ?>
        <button type="button" data-crm-view="chart"><i data-lucide="bar-chart-3"></i></button>
      </div>
    </div>
  </div>

  <div class="crm-table-wrap" data-view-list <?= $defaultView === 'kanban' ? 'hidden' : ''; ?>>
    <table class="crm-table">
      <thead>
        <tr>
          <?php foreach ($columns as $col): ?>
            <th><?= sales_e($col['label'] ?? ''); ?></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $row): ?>
          <tr data-crm-row <?= sales_row_attrs($row); ?>>
            <?php foreach ($columns as $col):
              $ck = (string) ($col['key'] ?? '');
              $type = (string) ($col['type'] ?? 'text');
              $val = (string) ($row[$ck] ?? '');
            ?>
              <td>
                <?php if ($type === 'person'): ?>
                  <div class="crm-person">
                    <span class="crm-avatar t-<?= sales_e(sales_tone($val)); ?>"><?= sales_e(sales_initials($val)); ?></span>
                    <div>
                      <strong><?= sales_e($val); ?></strong>
                      <span><?= sales_e($row['company'] ?? $row['subtitle'] ?? ''); ?></span>
                    </div>
                  </div>
                <?php elseif ($type === 'status'): ?>
                  <span class="crm-badge" data-s="<?= sales_e(strtolower($val)); ?>"><?= sales_e($val); ?></span>
                <?php elseif ($type === 'chip'): ?>
                  <span class="crm-badge"><?= sales_e($val); ?></span>
                <?php elseif ($type === 'score'): ?>
                  <span class="crm-score"><?= sales_e($val); ?><i><em style="width:<?= (int) $val; ?>%"></em></i></span>
                <?php elseif ($type === 'owner'): ?>
                  <div class="crm-person">
                    <span class="crm-avatar t-<?= sales_e(sales_tone($val)); ?>"><?= sales_e(sales_initials($val)); ?></span>
                    <strong><?= sales_e($val); ?></strong>
                  </div>
                <?php else: ?>
                  <?= sales_e($val); ?>
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($kanbanOn && $stages): ?>
    <div class="crm-kanban" data-view-kanban <?= $defaultView === 'kanban' ? '' : 'hidden'; ?>>
      <?php foreach ($stages as $stage): ?>
        <div class="crm-kanban-col">
          <h4><?= sales_e($stage); ?> <span><?php
            $count = 0;
            foreach ($rows as $row) {
              if (strcasecmp((string) ($row['stage'] ?? ''), $stage) === 0) {
                $count++;
              }
            }
            echo (int) $count;
          ?></span></h4>
          <?php foreach ($rows as $row):
            if (strcasecmp((string) ($row['stage'] ?? ''), $stage) !== 0) {
              continue;
            }
          ?>
            <article class="crm-deal-card" data-crm-card <?= sales_row_attrs($row); ?>>
              <strong><?= sales_e($row['name'] ?? ''); ?></strong>
              <span><?= sales_e($row['company'] ?? $row['subtitle'] ?? ''); ?></span>
              <b><?= sales_e($row['amount'] ?? $row['owner'] ?? ''); ?></b>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="crm-card" data-view-chart hidden>
    <div class="crm-card-h"><h3><?= sales_e($title); ?> mix</h3><span>By stage</span></div>
    <div class="crm-funnel">
      <?php
      $stageCounts = array();
      foreach ($rows as $row) {
        $s = (string) ($row['stage'] ?? 'Other');
        if (!isset($stageCounts[$s])) {
          $stageCounts[$s] = 0;
        }
        $stageCounts[$s]++;
      }
      $max = max(1, $stageCounts ? max($stageCounts) : 1);
      foreach ($stageCounts as $s => $c):
        $pct = (int) round(($c / $max) * 100);
      ?>
        <div class="crm-funnel-row">
          <small><?= sales_e($s); ?></small>
          <div class="crm-bar"><i style="width:<?= $pct; ?>%"></i></div>
          <small><?= (int) $c; ?></small>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
