<?php
/**
 * Shared ERP software list for the center API Reference page.
 *
 * Each software row uses its own catalogue slug. Empty slugs are not linked.
 */
$erpSoftwareGroups = isset($erpSoftwareGroups) && is_array($erpSoftwareGroups)
    ? $erpSoftwareGroups
    : array();
$catalogueEmptyMessage = isset($catalogueEmptyMessage) && trim((string) $catalogueEmptyMessage) !== ''
    ? trim((string) $catalogueEmptyMessage)
    : 'No ERP modules are visible for the current access.';

if (empty($erpSoftwareGroups)): ?>
    <div class="ag-note">
        <?= esc($catalogueEmptyMessage) ?>
    </div>
<?php else: ?>
    <?php foreach ($erpSoftwareGroups as $group): ?>
        <?php if (!is_array($group)) { continue; } ?>

        <?php if (!empty($group['is_group'])): ?>
            <?php
            $parentSlug = trim((string) ($group['key'] ?? ''));
            $children = isset($group['children']) && is_array($group['children'])
                ? $group['children']
                : array();
            ?>
            <div class="ag-endpoint-row ag-erp-software-stack">
                <a
                    class="ag-erp-software-stack-head"
                    href="<?= esc(
                        site_url(
                            'api-guide/module/' .
                            rawurlencode($parentSlug)
                        )
                    ) ?>"
                >
                    <span>
                        <strong><?= esc((string) ($group['name'] ?? 'Software')) ?></strong>
                        <small>
                            <?= esc((string) ((int) ($group['endpoint_count'] ?? 0))) ?> APIs
                        </small>
                    </span>
                </a>

                <div class="ag-erp-software-stack-body">
                    <?php foreach ($children as $child): ?>
                        <?php
                        if (!is_array($child)) { continue; }
                        $moduleSlug = trim((string) ($child['slug'] ?? ''));
                        if ($moduleSlug === '') { continue; }
                        ?>
                        <a
                            class="ag-erp-software-stack-child"
                            href="<?= esc(
                                site_url(
                                    'api-guide/module/' .
                                    rawurlencode($moduleSlug)
                                )
                            ) ?>"
                        >
                            <span>
                                <strong><?= esc($child['name'] ?? 'Module') ?></strong>
                                <small>
                                    <?= esc((string) ((int) ($child['endpoint_count'] ?? 0))) ?> APIs
                                </small>
                            </span>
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
            if ($moduleSlug === '') { continue; }
            ?>
            <a
                class="ag-endpoint-row"
                href="<?= esc(
                    site_url(
                        'api-guide/module/' .
                        rawurlencode($moduleSlug)
                    )
                ) ?>"
            >
                <span>
                    <strong><?= esc($module['name'] ?? 'Module') ?></strong>
                    <small>
                        <?= esc((string) ((int) ($module['endpoint_count'] ?? 0))) ?> APIs
                    </small>
                </span>
            </a>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>
