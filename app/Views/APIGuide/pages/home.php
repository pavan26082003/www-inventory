<section>
    <p class="ag-eyebrow">E-FACTOR DEVELOPER PLATFORM</p>
    <h1>E-Factor API Guide</h1>
    <p class="ag-lead">
        Central documentation portal for E-Factor APIs.
        The modules below are filtered from the logged-in account's
        real ERP access and company subscriptions.
    </p>

    <section class="ag-access-summary">
        <div class="ag-access-heading">
            <div>
                <p class="ag-eyebrow">YOUR API ACCESS</p>
                <h2>Available ERP modules</h2>
            </div>
        </div>

        <?php
        $erpSoftwareGroups = isset($erpSoftwareGroups) && is_array($erpSoftwareGroups)
            ? $erpSoftwareGroups
            : array();
        ?>
        <?php if (empty($erpSoftwareGroups)): ?>
            <div class="ag-note">
                No ERP application APIs are currently available for this user.
            </div>
        <?php else: ?>
            <div class="ag-subscription-grid">
                <?php foreach ($erpSoftwareGroups as $group): ?>
                    <?php if (!is_array($group)) { continue; } ?>
                    <?php if (!empty($group['is_group'])): ?>
                        <?php
                        $parentSlug = trim((string) ($group['key'] ?? 'sales_crm'));
                        ?>
                        <a
                            class="ag-subscription-card ag-subscription-software-group"
                            href="<?= esc(
                                site_url(
                                    'api-guide/module/' .
                                    rawurlencode(
                                        $parentSlug !== '' ? $parentSlug : 'sales_crm'
                                    )
                                )
                            ) ?>"
                        >
                            <span>
                                <strong><?= esc((string) ($group['name'] ?? 'Sales & CRM')) ?></strong>
                                <small>
                                    <?= esc((string) ((int) ($group['endpoint_count'] ?? 0))) ?>
                                    documented APIs
                                </small>
                            </span>
                            <span class="ag-chevron">›</span>
                        </a>
                        <?php
                        $children = isset($group['children']) && is_array($group['children'])
                            ? $group['children']
                            : array();
                        ?>
                        <?php foreach ($children as $child): ?>
                            <?php
                            if (!is_array($child)) { continue; }
                            $childSlug = trim((string) ($child['slug'] ?? ''));
                            if ($childSlug === '') { continue; }
                            ?>
                            <a
                                class="ag-subscription-card ag-subscription-software-child"
                                href="<?= esc(
                                    site_url(
                                        'api-guide/module/' .
                                        rawurlencode($childSlug)
                                    )
                                ) ?>"
                            >
                                <span>
                                    <strong><?= esc($child['name'] ?? 'Module') ?></strong>
                                    <small>
                                        <?= esc((string) ((int) ($child['endpoint_count'] ?? 0))) ?>
                                        documented APIs
                                    </small>
                                </span>
                                <span class="ag-chevron">›</span>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <?php
                        $module = isset($group['module']) && is_array($group['module'])
                            ? $group['module']
                            : array();
                        $moduleSlug = trim((string) ($module['slug'] ?? ''));
                        if ($moduleSlug === '') { continue; }
                        ?>
                        <a
                            class="ag-subscription-card"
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
                                    <?= esc((string) ((int) ($module['endpoint_count'] ?? 0))) ?>
                                    documented APIs
                                </small>
                            </span>
                            <span class="ag-chevron">›</span>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</section>
