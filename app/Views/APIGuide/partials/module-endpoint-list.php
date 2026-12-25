<?php
/**
 * Shared API documentation endpoint list for a catalogue module.
 *
 * Renders ag_groups as collapsed headings by default (accordion: one open).
 * Endpoint rows appear only when a group is expanded.
 *
 * Expects $module with optional precomputed $grouped endpoint map.
 * Optional $openGroupSlug expands that visible group on load (?group=).
 * Groups/endpoints must already be access-filtered by the controller.
 */
$module = isset($module) && is_array($module) ? $module : array();
$endpoints = isset($module['endpoints']) && is_array($module['endpoints'])
    ? $module['endpoints']
    : array();

if (!isset($grouped) || !is_array($grouped)) {
    $grouped = array();

    foreach ($endpoints as $endpoint) {
        if (!is_array($endpoint)) {
            continue;
        }

        $groupName = trim((string) ($endpoint['group_name'] ?? 'General'));
        if ($groupName === '') {
            $groupName = 'General';
        }

        if (!isset($grouped[$groupName])) {
            $grouped[$groupName] = array();
        }

        $grouped[$groupName][] = $endpoint;
    }
}

$moduleSlug = trim((string) ($module['slug'] ?? ''));
$emptyNote = isset($emptyNote) ? (string) $emptyNote : '';
$groupStyle = isset($groupStyle) ? (string) $groupStyle : '';
$openGroupSlug = strtolower(trim((string) ($openGroupSlug ?? '')));
$flatEndpoints = !empty($flatEndpoints);
$listPrefix = preg_replace(
    '/[^a-z0-9\-]+/i',
    '-',
    $moduleSlug !== '' ? $moduleSlug : 'module'
);

if ($moduleSlug === '') {
    return;
}

$visibleGroupSlugs = array();
foreach ($grouped as $items) {
    if (!is_array($items) || empty($items)) {
        continue;
    }

    $first = reset($items);
    if (!is_array($first)) {
        continue;
    }

    $slug = strtolower(trim((string) ($first['group_slug'] ?? '')));
    if ($slug !== '') {
        $visibleGroupSlugs[$slug] = true;
    }
}

if ($openGroupSlug !== '' && empty($visibleGroupSlugs[$openGroupSlug])) {
    $openGroupSlug = '';
}
?>

<?php if (empty($grouped)): ?>
    <div class="ag-note">
        <?= $emptyNote !== ''
            ? $emptyNote
            : 'No API endpoints have been registered for this module yet.' ?>
    </div>
<?php elseif ($flatEndpoints): ?>
    <div
        class="ag-endpoint-group-list ag-endpoint-flat-list"
        data-ag-endpoint-group-list
        data-ag-module-slug="<?= esc($moduleSlug) ?>"
    >
        <?php foreach ($grouped as $items): ?>
            <?php
            if (!is_array($items)) {
                continue;
            }
            foreach ($items as $endpoint):
                if (!is_array($endpoint)) {
                    continue;
                }

                $method = strtoupper((string) ($endpoint['http_method'] ?? 'GET'));
                $endpointId = (int) ($endpoint['id'] ?? 0);
                $endpointSlug = trim((string) ($endpoint['slug'] ?? ''));

                if ($endpointId <= 0 || $endpointSlug === '') {
                    continue;
                }
                ?>
                <a
                    class="ag-endpoint-row"
                    href="<?= esc(
                        site_url(
                            'api-guide/endpoint/'
                            . rawurlencode($moduleSlug)
                            . '/'
                            . rawurlencode($endpointSlug)
                        )
                    ) ?>"
                >
                    <span class="ag-method-badge <?= esc(strtolower($method)) ?>">
                        <?= esc($method) ?>
                    </span>

                    <span class="ag-endpoint-route-summary">
                        <code><?= esc((string) ($endpoint['path'] ?? '')) ?></code>
                        <strong><?= esc((string) ($endpoint['name'] ?? 'Endpoint')) ?></strong>
                    </span>

                    <span class="ag-chevron">›</span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div
        class="ag-endpoint-group-list"
        data-ag-endpoint-group-list
        data-ag-module-slug="<?= esc($moduleSlug) ?>"
        data-ag-open-group="<?= esc($openGroupSlug) ?>"
    >
        <?php
        $groupIndex = 0;

        foreach ($grouped as $groupName => $items):
            $groupIndex++;

            if (!is_array($items) || empty($items)) {
                continue;
            }

            $first = reset($items);
            $groupSlug = '';

            if (is_array($first)) {
                $groupSlug = strtolower(trim((string) ($first['group_slug'] ?? '')));
            }

            if ($groupSlug === '') {
                $groupSlug = 'group-' . $groupIndex;
            }

            $isOpen = ($openGroupSlug !== '' && $groupSlug === $openGroupSlug);
            $panelId = 'ag-ep-group-' . $listPrefix . '-' . $groupSlug . '-' . $groupIndex;
            $toggleId = $panelId . '-toggle';
            ?>

            <section
                class="ag-endpoint-group ag-endpoint-group-collapsible<?= $isOpen ? ' open' : '' ?>"
                data-ag-endpoint-group
                data-ag-group-slug="<?= esc($groupSlug) ?>"
                <?= $groupStyle !== '' ? ' style="' . esc($groupStyle) . '"' : '' ?>
            >
                <button
                    type="button"
                    class="ag-endpoint-group-toggle"
                    id="<?= esc($toggleId) ?>"
                    data-ag-endpoint-group-toggle
                    aria-expanded="<?= $isOpen ? 'true' : 'false' ?>"
                    aria-controls="<?= esc($panelId) ?>"
                >
                    <span class="ag-chevron" aria-hidden="true">›</span>
                    <span class="ag-endpoint-group-title">
                        <?= esc((string) $groupName) ?>
                    </span>
                </button>

                <div
                    class="ag-endpoint-group-body"
                    id="<?= esc($panelId) ?>"
                    role="region"
                    aria-labelledby="<?= esc($toggleId) ?>"
                    <?php if (!$isOpen): ?>hidden<?php endif; ?>
                >
                    <?php foreach ($items as $endpoint): ?>
                        <?php
                        if (!is_array($endpoint)) {
                            continue;
                        }

                        $method = strtoupper((string) ($endpoint['http_method'] ?? 'GET'));
                        $endpointId = (int) ($endpoint['id'] ?? 0);
                        $endpointSlug = trim((string) ($endpoint['slug'] ?? ''));

                        if ($endpointId <= 0 || $endpointSlug === '') {
                            continue;
                        }
                        ?>

                        <a
                            class="ag-endpoint-row"
                            href="<?= esc(
                                site_url(
                                    'api-guide/endpoint/'
                                    . rawurlencode($moduleSlug)
                                    . '/'
                                    . rawurlencode($endpointSlug)
                                )
                            ) ?>"
                        >
                            <span class="ag-method-badge <?= esc(strtolower($method)) ?>">
                                <?= esc($method) ?>
                            </span>

                            <span class="ag-endpoint-route-summary">
                                <code><?= esc((string) ($endpoint['path'] ?? '')) ?></code>
                                <strong><?= esc((string) ($endpoint['name'] ?? 'Endpoint')) ?></strong>
                            </span>

                            <span class="ag-chevron">›</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
