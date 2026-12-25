<?php
$active = isset($settings_active_page) ? (string) $settings_active_page : 'inventory-settings';
$permissions = isset($inventory_permissions) && is_array($inventory_permissions) ? $inventory_permissions : array();
$context = isset($inventory_context) && is_array($inventory_context) ? $inventory_context : array();
$canSettings = in_array('inventory.*', $permissions, true) || in_array('inventory.settings.manage', $permissions, true);
$canAccess = in_array('inventory.*', $permissions, true) || in_array('inventory.access_control.manage', $permissions, true);
$sections = array(
    array('page' => 'inventory-settings', 'label' => 'Operations', 'caption' => 'Stock and workflow', 'icon' => 'sliders-horizontal', 'show' => $canSettings),
    array('page' => 'approval-rules', 'label' => 'Approvals', 'caption' => 'Posting controls', 'icon' => 'shield-check', 'show' => $canSettings),
    array('page' => 'numbering-rules', 'label' => 'Numbering', 'caption' => 'Documents', 'icon' => 'binary', 'show' => $canSettings),
    array('page' => 'valuation-method', 'label' => 'Valuation', 'caption' => 'Cost policy', 'icon' => 'calculator', 'show' => $canSettings),
    array('page' => 'employees', 'label' => 'Users', 'caption' => 'Access directory', 'icon' => 'users', 'show' => $canAccess),
    array('page' => 'roles-permissions', 'label' => 'Roles', 'caption' => 'Permissions', 'icon' => 'key-round', 'show' => $canAccess),
    array('page' => 'company-branches', 'label' => 'Context', 'caption' => 'Company and branch', 'icon' => 'building-2', 'show' => true),
    array('page' => 'my-profile', 'label' => 'Profile', 'caption' => 'Factor identity', 'icon' => 'user-round', 'show' => true),
    array('page' => 'appearance', 'label' => 'Appearance', 'caption' => 'Theme', 'icon' => 'palette', 'show' => true),
);
$childData = get_defined_vars();
?>
<section class="inv-settings-workspace" data-inventory-settings-workspace data-active-settings-page="<?= esc($active) ?>">
    <header class="isw-hero">
        <div class="isw-hero-main">
            <span class="isw-hero-icon" aria-hidden="true"><i data-lucide="settings-2"></i></span>
            <div class="isw-hero-copy">
                <span class="isw-eyebrow">Inventory configuration</span>
                <h2>Settings Workspace</h2>
                <p>Manage operational policy, access, numbering, identity context and module preferences from one governed workspace.</p>
            </div>
        </div>
        <div class="isw-scope" aria-label="Current settings scope">
            <span><i data-lucide="building-2"></i><?= esc((string) ($context['brand_name'] ?? 'Current company')) ?></span>
            <span><i data-lucide="git-branch"></i><?= esc((string) ($context['branch_name'] ?? 'Current branch')) ?></span>
            <span class="isw-access"><i data-lucide="shield-check"></i><?= esc(ucwords((string) ($context['access_level'] ?? 'member'))) ?></span>
        </div>
    </header>

    <nav class="isw-nav" aria-label="Inventory settings sections">
        <?php foreach ($sections as $section): ?>
            <?php if (empty($section['show'])) { continue; } ?>
            <button type="button" class="isw-nav-item<?= $active === $section['page'] ? ' is-active' : '' ?>" data-settings-page="<?= esc($section['page']) ?>" aria-current="<?= $active === $section['page'] ? 'page' : 'false' ?>">
                <span class="isw-nav-icon"><i data-lucide="<?= esc($section['icon']) ?>"></i></span>
                <span><strong><?= esc($section['label']) ?></strong><small><?= esc($section['caption']) ?></small></span>
            </button>
        <?php endforeach; ?>
    </nav>

    <div class="isw-content">
        <?= view($settings_child_view, $childData) ?>
    </div>
</section>
<link rel="stylesheet" href="<?= esc(base_url('Inventory_Assets/css/inventory-settings-workspace.css') . '?v=20261106-hrms-settings-v1') ?>">
<script>
(function(){
    var roots = document.querySelectorAll('[data-inventory-settings-workspace]');
    var root = roots.length ? roots[roots.length - 1] : null;
    if (!root || root.dataset.navigationReady === '1') { return; }
    root.dataset.navigationReady = '1';
    root.addEventListener('click', function(event){
        var button = event.target.closest('[data-settings-page]');
        if (!button || !root.contains(button)) { return; }
        var page = button.getAttribute('data-settings-page') || 'inventory-settings';
        var label = button.querySelector('strong');
        if (typeof window.InventoryNavigate === 'function') {
            window.InventoryNavigate(page, label ? label.textContent : 'Settings', 'Inventory & Warehouse • Settings', {});
        }
    });
    if (window.lucide && typeof window.lucide.createIcons === 'function') { window.lucide.createIcons(); }
}());
</script>
