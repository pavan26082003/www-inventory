<?php
/** One Masters sidebar route, two independently maintained BOM workspaces. */
$requested = strtolower((string) (service('request')->getGet('bom_tab') ?? 'production'));
$selectedTab = $requested === 'packaging' ? 'packaging' : 'production';
$permissions = isset($inventory_permissions) && is_array($inventory_permissions) ? $inventory_permissions : array();
$canManage = in_array('inventory.*', $permissions, true)
    || in_array('inventory.masters.manage', $permissions, true)
    || in_array('inventory.masters.items.manage', $permissions, true);
?>
<link rel="stylesheet" href="<?= esc(base_url('Inventory_Assets/css/bom-masters.css') . '?v=20261125-bom-align') ?>">
<link rel="stylesheet" href="<?= esc(base_url('Inventory_Assets/css/masters-selected-operations.css') . '?v=20261125-bom-align') ?>">

<section id="inventoryBomMastersWorkspace" class="ibm-workspace" data-default-tab="<?= esc($selectedTab) ?>" data-can-manage="<?= $canManage ? '1' : '0' ?>">
    <header class="ibm-header">
        <div class="ibm-header-title">
            <div class="ibm-header-icon"><i data-lucide="layers-3"></i></div>
            <div>
                <p class="ibm-kicker">INVENTORY / BOMS</p>
                <h1>BOM Masters</h1>
                <p class="ibm-subtitle">Create and maintain production and packaging material requirements.</p>
            </div>
        </div>
        <div class="ibm-header-actions">
            <button class="ibm-button" type="button" data-bom-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
            <button class="ibm-button primary" type="button" data-bom-create<?= $canManage ? '' : ' hidden' ?>><i data-lucide="plus"></i> <span data-create-label>New Production BOM</span></button>
        </div>
    </header>


    <div class="ibm-panel" data-bom-panel="production" role="tabpanel" hidden>
        <?= view('Inventory/Pages/Masters/Bom/production_bom', array('inventory_context' => $inventory_context ?? array(), 'inventory_permissions' => $inventory_permissions ?? array())) ?>
    </div>
    <div class="ibm-panel" data-bom-panel="packaging" role="tabpanel" hidden>
        <?= view('Inventory/Pages/Masters/Bom/packaging_bom', array('inventory_context' => $inventory_context ?? array(), 'inventory_permissions' => $inventory_permissions ?? array())) ?>
    </div>
</section>
<link rel="stylesheet" href="<?= esc(base_url('Inventory_Assets/css/bom-masters-premium.css') . '?v=20261125-bom-align') ?>">
<link rel="stylesheet" href="<?= esc(base_url('Inventory_Assets/css/bom-masters-refined.css') . '?v=20261125-bom-align') ?>">
<script>
(function () {
  'use strict';
  var root = document.getElementById('inventoryBomMastersWorkspace');
  if (!root || root.dataset.initialized === '1') return;
  root.dataset.initialized = '1';
  var selected = root.dataset.defaultTab === 'packaging' ? 'packaging' : 'production';
  function active(tab, writeUrl) {
    if (selected === 'production' && tab === 'packaging') {
      var activeDrawer = root.querySelector('#inventoryBomPage [data-layer].open');
      var closeDrawer = activeDrawer && activeDrawer.querySelector('[data-close]');
      if (closeDrawer) closeDrawer.click();
    }
    selected = tab === 'packaging' ? 'packaging' : 'production';
    Array.prototype.forEach.call(root.querySelectorAll('[data-bom-tab]'), function(b) {
      var on = b.dataset.bomTab === selected;
      b.classList.toggle('is-active', on);
      b.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    Array.prototype.forEach.call(root.querySelectorAll('[data-bom-panel]'), function(p) { p.hidden = p.dataset.bomPanel !== selected; });
    root.querySelector('[data-create-label]').textContent = selected === 'packaging' ? 'New Packaging BOM' : 'New Production BOM';
    if (writeUrl && window.history && window.URL) {
      try { var url = new URL(window.location.href); url.searchParams.set('page', 'boms'); url.searchParams.set('bom_tab', selected); window.history.replaceState(window.history.state || {}, '', url.toString()); } catch (e) {}
    }
    if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
  }
  root.addEventListener('click', function(e) {
    var tab = e.target.closest('[data-bom-tab]');
    if (tab) { active(tab.dataset.bomTab, true); return; }
    if (e.target.closest('[data-bom-create]')) {
      if (selected === 'production') {
        var p = root.querySelector('#inventoryBomPage');
        if (p) p.dispatchEvent(new CustomEvent('inventory:bom:new'));
      } else root.dispatchEvent(new CustomEvent('inventory:packaging:new'));
      return;
    }
    if (e.target.closest('[data-bom-refresh]')) {
      if (selected === 'production') {
        var btn = root.querySelector('#inventoryBomPage [data-reload]'); if (btn) btn.click();
      } else root.dispatchEvent(new CustomEvent('inventory:packaging:refresh'));
    }
  });
  active(selected, false);
})();
</script>
