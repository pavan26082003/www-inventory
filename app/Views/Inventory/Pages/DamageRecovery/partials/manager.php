<nav class="dr-tabs" aria-label="Damage and Recovery manager workspaces">
    <?php foreach (array('incoming'=>array('package-x','Incoming Goods'),'progress'=>array('wrench','Recovery in Progress'),'review'=>array('clipboard-check','Manager Review'),'completed'=>array('history','Completed')) as $tab=>$meta): ?>
        <button type="button" data-dr-tab="<?= esc($tab) ?>" aria-pressed="false"><i data-lucide="<?= esc($meta[0]) ?>"></i><?= esc($meta[1]) ?><span class="dr-tab-count" data-dr-count="<?= esc($tab) ?>" hidden></span></button>
    <?php endforeach; ?>
</nav>
