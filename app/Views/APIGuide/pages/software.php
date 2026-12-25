<?php
/**
 * Synthetic ERP software documentation page (Sales & CRM).
 *
 * Documentation / API browsing only. Catalogue management actions stay on
 * /api-guide/admin. Composes the existing sales + crm catalogues.
 */
$software = isset($selectedModule) && is_array($selectedModule)
    ? $selectedModule
    : array();

if (!empty($catalogContentUrl) && empty($software['slug']) && empty($software['is_synthetic_software'])) {
    ?>
    <div data-ag-catalog-content data-url="<?= esc((string) $catalogContentUrl, 'attr') ?>">
        <div class="ag-note" data-ag-catalog-status>Loading documentation…</div>
    </div>
    <?php
    return;
}

$children = isset($software['children']) && is_array($software['children'])
    ? $software['children']
    : array();

$softwareName = trim(
    (string) ($software['name'] ?? $software['software_name'] ?? 'Sales & CRM')
);
$totalApis = (int) ($software['endpoint_count'] ?? 0);

if ($totalApis <= 0) {
    foreach ($children as $child) {
        if (!is_array($child)) {
            continue;
        }

        $totalApis += isset($child['endpoints']) && is_array($child['endpoints'])
            ? count($child['endpoints'])
            : (int) ($child['endpoint_count'] ?? 0);
    }
}
?>

<section>
    <p class="ag-eyebrow">
        API REFERENCE / ERP / <?= esc($softwareName) ?>
    </p>

    <h1><?= esc($softwareName) ?></h1>

    <p class="ag-lead">
        <?= esc((string) $totalApis) ?> APIs
    </p>

    <?php if (empty($children)): ?>
        <div class="ag-note">
            No Sales &amp; CRM modules are available for the current access.
        </div>
    <?php else: ?>
        <?php foreach ($children as $child): ?>
            <?php
            if (!is_array($child)) {
                continue;
            }

            $childSlug = trim((string) ($child['slug'] ?? ''));
            $childName = trim((string) ($child['name'] ?? 'Module'));
            $childEndpoints = isset($child['endpoints']) && is_array($child['endpoints'])
                ? $child['endpoints']
                : array();
            $childCount = count($childEndpoints);

            if ($childSlug === '') {
                continue;
            }
            ?>

            <section class="ag-endpoint-group" style="margin-top:22px">
                <h2 style="margin-bottom:4px">
                    <a
                        href="<?= esc(
                            site_url(
                                'api-guide/module/' .
                                rawurlencode($childSlug)
                            )
                        ) ?>"
                        style="color:inherit;text-decoration:none"
                    >
                        <?= esc($childName) ?>
                    </a>
                </h2>

                <p class="ag-lead" style="margin:0 0 12px">
                    <?= esc((string) $childCount) ?> APIs
                </p>

                <?= view(
                    'APIGuide/partials/module-endpoint-list',
                    array(
                        'module' => $child,
                        'openGroupSlug' => isset($openGroupSlug) ? (string) $openGroupSlug : '',
                        'groupStyle' => 'margin-top:10px',
                    )
                ) ?>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
