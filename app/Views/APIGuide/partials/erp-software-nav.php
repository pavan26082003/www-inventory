<?php
/**
 * Shared ERP software navigation tree.
 *
 * Each entitled software row is one link. Rows without a catalogue slug are not linked.
 */
$erpSoftwareGroups = isset($erpSoftwareGroups) && is_array($erpSoftwareGroups)
    ? $erpSoftwareGroups
    : array();
$selectedModuleSlug = isset($selectedModuleSlug)
    ? trim((string) $selectedModuleSlug)
    : '';
$linkClass = isset($erpNavLinkClass)
    ? trim((string) $erpNavLinkClass)
    : 'ag-reference-module-link ag-erp-module-link';
$showCounts = !isset($erpNavShowCounts) || !empty($erpNavShowCounts);
$catalogueEmptyMessage = isset($catalogueEmptyMessage) && trim((string) $catalogueEmptyMessage) !== ''
    ? trim((string) $catalogueEmptyMessage)
    : 'No ERP application APIs are available for your current access.';

if (empty($erpSoftwareGroups)): ?>
    <div class="ag-empty-nav">
        <?= esc($catalogueEmptyMessage) ?>
    </div>
<?php else: ?>
    <?php foreach ($erpSoftwareGroups as $group): ?>
        <?php if (!is_array($group)) { continue; } ?>

        <?php if (!empty($group['is_group'])): ?>
            <?php
            $parentSlug = trim((string) ($group['key'] ?? ''));
            $parentSelected = $selectedModuleSlug !== '' && $parentSlug !== '' && $selectedModuleSlug === $parentSlug;
            ?>
            <div class="ag-erp-software-group">
                <?php if ($parentSlug === ''): ?>
                <span class="ag-erp-software-label">
                    <span>◇</span>
                    <span><?= esc((string) ($group['name'] ?? 'Software')) ?></span>
                </span>
                <?php else: ?>
                <a
                    class="ag-erp-software-label <?= $parentSelected ? 'active' : '' ?>"
                    href="<?= esc(site_url('api-guide/module/' . rawurlencode($parentSlug))) ?>"
                >
                    <span>◇</span>
                    <span><?= esc((string) ($group['name'] ?? 'Software')) ?></span>
                    <?php if ($showCounts && isset($group['endpoint_count'])): ?>
                        <small><?= (int) $group['endpoint_count'] ?></small>
                    <?php endif; ?>
                </a>
                <?php endif; ?>

                <div class="ag-erp-software-children">
                    <?php
                    $children = isset($group['children']) && is_array($group['children'])
                        ? $group['children']
                        : array();
                    ?>
                    <?php foreach ($children as $child): ?>
                        <?php
                        if (!is_array($child)) { continue; }
                        $moduleSlug = trim((string) ($child['slug'] ?? ''));
                        if ($moduleSlug === '') { continue; }
                        $moduleSelected = $selectedModuleSlug !== ''
                            && $moduleSlug === $selectedModuleSlug;
                        ?>
                        <a
                            class="<?= esc($linkClass) ?> <?= $moduleSelected ? 'active' : '' ?>"
                            href="<?= esc(
                                site_url(
                                    'api-guide/module/' .
                                    rawurlencode($moduleSlug)
                                )
                            ) ?>"
                        >
                            <span>◆</span>
                            <span><?= esc($child['name'] ?? 'Module') ?></span>
                            <?php if ($showCounts && isset($child['endpoint_count'])): ?>
                                <small><?= (int) $child['endpoint_count'] ?></small>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <?php
            $module = isset($group['module']) && is_array($group['module'])
                ? $group['module']
                : (
                    isset($group['children'][0]) && is_array($group['children'][0])
                        ? $group['children'][0]
                        : array()
                );
            $moduleSlug = trim((string) ($module['slug'] ?? ''));
            $moduleSelected = $selectedModuleSlug !== ''
                && $moduleSlug !== ''
                && $moduleSlug === $selectedModuleSlug;
            $emptyDocs = $moduleSlug === '' || (($module['documentation_state'] ?? '') === 'empty');
            ?>
            <?php if ($emptyDocs): ?>
            <span class="<?= esc($linkClass) ?>">
                <span>◇</span>
                <span><?= esc($module['name'] ?? 'Software') ?></span>
                <small>No documentation imported</small>
            </span>
            <?php else: ?>
            <a
                class="<?= esc($linkClass) ?> <?= $moduleSelected ? 'active' : '' ?>"
                href="<?= esc(site_url('api-guide/module/' . rawurlencode($moduleSlug))) ?>"
            >
                <span>◇</span>
                <span><?= esc($module['name'] ?? 'Module') ?></span>
                <?php if ($showCounts && isset($module['endpoint_count'])): ?>
                    <small><?= (int) $module['endpoint_count'] ?></small>
                <?php endif; ?>
            </a>
            <?php endif; ?>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>
