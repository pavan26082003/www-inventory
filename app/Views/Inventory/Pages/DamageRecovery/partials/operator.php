<nav class="dr-tabs" aria-label="Damage and Recovery operational workspaces">
    <button type="button" data-dr-tab="available" aria-pressed="false"><i data-lucide="clipboard-list"></i> Available Tasks <span class="dr-tab-count" data-dr-count="available" hidden></span></button>
    <?php if ($drRepair): ?><button type="button" data-dr-tab="mine" aria-pressed="false"><i data-lucide="wrench"></i> My Tasks <span class="dr-tab-count" data-dr-count="mine" hidden></span></button><?php endif; ?>
    <button type="button" data-dr-tab="submitted" aria-pressed="false"><i data-lucide="send"></i> Submitted <span class="dr-tab-count" data-dr-count="submitted" hidden></span></button>
    <button type="button" data-dr-tab="completed" aria-pressed="false"><i data-lucide="history"></i> Completed <span class="dr-tab-count" data-dr-count="completed" hidden></span></button>
</nav>
