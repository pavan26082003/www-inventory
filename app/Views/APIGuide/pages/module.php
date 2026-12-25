<?php

$module = isset($selectedModule) && is_array($selectedModule)
    ? $selectedModule
    : array();

if (!empty($catalogContentUrl) && empty($module['slug']) && empty($module['is_synthetic_software'])) {
    ?>
    <div data-ag-catalog-content data-url="<?= esc((string) $catalogContentUrl, 'attr') ?>">
        <div class="ag-note" data-ag-catalog-status>Loading documentation…</div>
    </div>
    <?php
    return;
}

$endpoints = isset($module['endpoints']) && is_array($module['endpoints'])
    ? $module['endpoints']
    : array();

$grouped = array();

$moduleSlug = strtolower(
    trim(
        (string) (
            $module['slug']
            ?? ''
        )
    )
);

/*
 * Users remains visible in API Reference, but it is a protected/common
 * platform module. Do not show module-management actions on its public
 * module page.
 */
$isUsersModule = ($moduleSlug === 'users');

$referenceArea = !empty($module['is_platform'])
    ? 'PLATFORM'
    : 'ERP';

$softwareName = trim((string) ($module['software_name'] ?? ''));
$isSalesCrmChild = !empty($module['is_sales_crm_child']);
if ($isSalesCrmChild && $softwareName === '') {
    $softwareName = 'Sales & CRM';
}

foreach ($endpoints as $endpoint) {
    $groupName = trim(
        (string) (
            $endpoint['group_name']
            ?? 'General'
        )
    );

    if ($groupName === '') {
        $groupName = 'General';
    }

    if (!isset($grouped[$groupName])) {
        $grouped[$groupName] = array();
    }

    $grouped[$groupName][] = $endpoint;
}

?>

<section>

    <p class="ag-eyebrow">
        API REFERENCE / <?= esc($referenceArea) ?><?php
        if ($isSalesCrmChild && $softwareName !== ''):
            ?> / <?= esc($softwareName) ?><?php
        endif;
        ?>
    </p>

    <h1>
        <?= esc($module['name'] ?? 'Module') ?>
    </h1>


    <?php if (!$isUsersModule): ?>
    <div class="ag-public-title-actions">

        <p class="ag-lead">
            <?= esc(
                $module['description']
                    ?? 'Documented APIs available for this module.'
            ) ?>
        </p>


    </div>
    <?php endif; ?>


    <?= view(
        'APIGuide/partials/module-endpoint-list',
        array(
            'module' => $module,
            'grouped' => $grouped,
            'openGroupSlug' => isset($openGroupSlug) ? (string) $openGroupSlug : '',
            'groupStyle' => '',
            /*
             * Test APIs (platform Users module) lists endpoints directly.
             * ERP software keeps Software → Module → API grouping.
             */
            'flatEndpoints' => $isUsersModule,
        )
    ) ?>

</section>
