<?php
/**
 * Inventory Master Page Shared View
 * Place this file in: app/Views/Inventory/Pages/_master-page.php
 * PHP 7.4.33 compatible.
 */

if (!isset($masterPageConfig) || !is_array($masterPageConfig)) {
    echo '<div class="inv-error-card"><strong>Master page config missing.</strong></div>';
    return;
}

$context = isset($inventory_context) && is_array($inventory_context) ? $inventory_context : array();

$apiQuery = http_build_query(array(
    'user_id' => isset($context['user_id']) ? (int) $context['user_id'] : 0,
    'brand_id' => \App\Services\ERP\CanonicalBrandId::grantBrandKey($context['brand_id'] ?? ''),
    'branch_id' => isset($context['branch_id']) ? \App\Services\ERP\FactorBranchId::normalize($context['branch_id']) : 0,
    'appuser' => isset($context['email']) ? (string) $context['email'] : '',
));

$brandName = isset($context['brand_name']) ? (string) $context['brand_name'] : 'Selected Brand';
$branchName = isset($context['branch_name']) ? (string) $context['branch_name'] : 'Selected Branch';

$configDefaults = array(
    'page_key' => 'master',
    'title' => 'Master',
    'subtitle' => 'Inventory master records',
    'kicker' => 'Inventory Master',
    'icon' => 'database',
    'list_endpoint' => '',
    'save_endpoint' => '',
    'toggle_endpoint' => '',
    'add_label' => 'Add Record',
    'modal_add_title' => 'Add Record',
    'modal_edit_title' => 'Edit Record',
    'list_title' => 'Records',
    'list_note' => 'Manage active and inactive records.',
    'search_placeholder' => 'Search records',
    'search_fields' => array(),
    'title_field' => 'name',
    'subtitle_field' => 'code',
    'badge_field' => 'status',
    'badge_active_value' => 'active',
    'row_icon' => 'database',
    'row_icon_color' => 'blue',
    'filters' => array(),
    'stats' => array(),
    'meta' => array(),
    'fields' => array(),
    'dropdowns' => false,
    'can_edit' => true,
    'can_toggle' => true,
    'default_values' => array(),
    'export_name' => 'inventory_master_records.csv',
);

$config = array_merge($configDefaults, $masterPageConfig);
$jsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;

if (!function_exists('inventory_master_attr')) {
    function inventory_master_attr($value)
    {
        return esc((string) $value);
    }
}

if (!function_exists('inventory_master_static_options')) {
    function inventory_master_static_options(array $options)
    {
        $html = '';
        foreach ($options as $value => $label) {
            $html .= '<option value="' . inventory_master_attr($value) . '">' . esc((string) $label) . '</option>';
        }
        return $html;
    }
}
?>

<section
    class="inv-master-view"
    data-master-key="<?= inventory_master_attr($config['page_key']) ?>"
    data-api-base="<?= inventory_master_attr(site_url('api/v1/inventory/masters')) ?>"
    data-api-query="<?= inventory_master_attr($apiQuery) ?>"
>
    <style>
        .inv-master-view,
        .inv-master-view * {
            box-sizing: border-box;
        }

        .inv-master-view {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow-x: hidden;
            color: var(--inv-text);
        }

        .imv-hero {
            width: 100%;
            min-width: 0;
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-md);
            background:
                radial-gradient(circle at 4% 0%, var(--inv-blue-soft), transparent 28%),
                radial-gradient(circle at 96% 6%, var(--inv-emerald-soft), transparent 30%),
                var(--inv-surface);
            box-shadow: var(--inv-shadow-sm);
            padding: 16px;
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 14px;
            align-items: start;
            margin-bottom: 14px;
        }

        .imv-kicker {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-height: 26px;
            padding: 5px 9px;
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-sm);
            background: var(--inv-surface);
            color: var(--inv-text-soft);
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .imv-kicker svg,
        .imv-btn svg,
        .imv-mini svg,
        .imv-row-icon svg,
        .imv-chip svg {
            width: 16px;
            height: 16px;
            display: block;
            flex: 0 0 auto;
        }

        .imv-hero h1 {
            margin: 0;
            color: var(--inv-text);
            font-size: clamp(22px, 2vw, 29px);
            line-height: 1.12;
            letter-spacing: -0.03em;
            font-weight: 600;
        }

        .imv-hero p {
            margin: 7px 0 0;
            max-width: 760px;
            color: var(--inv-muted);
            font-size: 13px;
            line-height: 1.55;
            font-weight: 500;
        }

        .imv-context {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 11px;
        }

        .imv-chip {
            min-width: 0;
            min-height: 26px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 5px 9px;
            border-radius: var(--inv-radius-sm);
            font-size: 12px;
            font-weight: 600;
            background: var(--inv-primary-soft);
            color: var(--inv-text-soft);
            white-space: nowrap;
        }

        .imv-chip.blue { background: var(--inv-blue-soft); color: var(--inv-blue); }
        .imv-chip.green { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
        .imv-chip.amber { background: var(--inv-amber-soft); color: var(--inv-amber); }
        .imv-chip.red { background: var(--inv-red-soft); color: var(--inv-red); }
        .imv-chip.violet { background: var(--inv-violet-soft); color: var(--inv-violet); }
        .imv-chip.slate { background: var(--inv-slate-soft); color: var(--inv-slate); }

        .imv-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: flex-end;
        }

        .imv-btn,
        .imv-mini {
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-sm);
            background: var(--inv-surface);
            color: var(--inv-text);
            box-shadow: var(--inv-shadow-sm);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
            line-height: 1;
        }

        .imv-btn {
            min-height: 38px;
            padding: 9px 12px;
        }

        .imv-mini {
            width: 34px;
            height: 34px;
            padding: 0;
            color: var(--inv-muted);
        }

        .imv-btn:hover,
        .imv-mini:hover {
            background: var(--inv-surface-soft);
            border-color: var(--inv-border-strong);
        }

        .imv-btn-primary {
            background: var(--inv-primary);
            border-color: var(--inv-primary);
            color: var(--inv-surface);
        }

        html[data-theme="dark"] .imv-btn-primary {
            color: var(--inv-bg);
        }

        .imv-alert {
            display: none;
            margin-bottom: 12px;
            border-radius: var(--inv-radius-md);
            padding: 11px 12px;
            font-size: 13px;
            font-weight: 600;
        }

        .imv-alert.show { display: block; }
        .imv-alert.success { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
        .imv-alert.error { background: var(--inv-red-soft); color: var(--inv-red); }

        .imv-summary {
            width: 100%;
            min-width: 0;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
            margin-bottom: 14px;
        }

        .imv-stat {
            min-width: 0;
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-md);
            background: var(--inv-surface);
            box-shadow: var(--inv-shadow-sm);
            padding: 12px;
            position: relative;
            overflow: hidden;
        }

        .imv-stat span {
            display: block;
            color: var(--inv-muted);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .035em;
            font-weight: 600;
        }

        .imv-stat strong {
            display: block;
            margin-top: 7px;
            color: var(--inv-text);
            font-size: 21px;
            line-height: 1;
            font-weight: 600;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .imv-card {
            --inv-master-panel-height: clamp(620px, calc(100dvh - 180px), 860px);
            width: 100%;
            max-width: 100%;
            min-width: 0;
            height: var(--inv-master-panel-height);
            min-height: 620px;
            max-height: 860px;
            display: flex;
            flex-direction: column;
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-md);
            background: var(--inv-surface);
            box-shadow: var(--inv-shadow-sm);
            overflow: hidden;
        }

        .imv-card-head {
            padding: 14px 15px;
            border-bottom: 1px solid var(--inv-border);
            display: flex;
            justify-content: space-between;
            gap: 12px;
            align-items: flex-start;
        }

        .imv-card-head h2 {
            margin: 0;
            color: var(--inv-text);
            font-size: 16px;
            font-weight: 600;
        }

        .imv-card-head small {
            display: block;
            margin-top: 4px;
            color: var(--inv-muted);
            font-size: 12px;
            font-weight: 500;
            line-height: 1.45;
        }

        .imv-card-body {
            flex: 1 1 auto;
            min-height: 0;
            padding: 15px;
            min-width: 0;
            overflow: auto;
        }

        .imv-toolbar {
            display: grid;
            grid-template-columns: minmax(220px, 1fr);
            gap: 9px;
            margin-bottom: 12px;
        }

        .imv-toolbar.has-filters {
            grid-template-columns: minmax(220px, 1fr) repeat(auto-fit, minmax(160px, 210px));
        }

        .imv-search,
        .imv-filter {
            min-width: 0;
            min-height: 38px;
            border: 1px solid var(--inv-control-border);
            border-radius: var(--inv-radius-sm);
            background: var(--inv-surface);
            color: var(--inv-text);
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0 10px;
        }

        .imv-search svg {
            width: 16px;
            height: 16px;
            color: var(--inv-muted);
        }

        .imv-search input,
        .imv-filter select {
            width: 100%;
            min-width: 0;
            height: 36px;
            border: 0;
            outline: 0;
            background: transparent;
            color: var(--inv-text);
            font-size: 13px;
            font-weight: 500;
        }

        .imv-list {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            display: grid;
            gap: 9px;
            overflow-x: hidden;
        }

        .imv-row {
            width: 100%;
            min-width: 0;
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-md);
            background: var(--inv-surface-soft);
            padding: 12px;
            display: grid;
            grid-template-columns: minmax(220px, 1.1fr) minmax(0, 1.7fr) auto;
            gap: 11px;
            align-items: center;
        }

        .imv-row > *,
        .imv-row-main,
        .imv-row-title,
        .imv-row-meta,
        .imv-data {
            min-width: 0;
        }

        .imv-row-main {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .imv-row-icon {
            width: 36px;
            height: 36px;
            flex: 0 0 36px;
            border-radius: var(--inv-radius-sm);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            line-height: 0;
        }

        .imv-row-icon.blue { background: var(--inv-blue-soft); color: var(--inv-blue); }
        .imv-row-icon.green { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
        .imv-row-icon.amber { background: var(--inv-amber-soft); color: var(--inv-amber); }
        .imv-row-icon.violet { background: var(--inv-violet-soft); color: var(--inv-violet); }
        .imv-row-icon.cyan { background: var(--inv-cyan-soft); color: var(--inv-cyan); }
        .imv-row-icon.slate { background: var(--inv-slate-soft); color: var(--inv-slate); }

        .imv-row-title strong {
            display: block;
            color: var(--inv-text);
            font-size: 13px;
            font-weight: 600;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .imv-row-title span {
            display: block;
            margin-top: 3px;
            color: var(--inv-muted);
            font-size: 12px;
            font-weight: 500;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .imv-row-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(105px, 1fr));
            gap: 8px;
            align-items: center;
        }

        .imv-data {
            color: var(--inv-muted);
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .025em;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .imv-data strong {
            display: block;
            margin-top: 3px;
            color: var(--inv-text-soft);
            font-size: 12px;
            font-weight: 600;
            text-transform: none;
            letter-spacing: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .imv-row-actions {
            display: flex;
            justify-content: flex-end;
            gap: 6px;
            min-width: 74px;
        }

        .imv-empty {
            min-height: 132px;
            border: 1px dashed var(--inv-border-strong);
            border-radius: var(--inv-radius-md);
            display: grid;
            place-items: center;
            text-align: center;
            color: var(--inv-muted);
            font-weight: 600;
            background: var(--inv-surface-soft);
            padding: 22px;
        }

        .imv-modal {
            position: fixed;
            inset: 0;
            z-index: 2500;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 18px;
            background: rgba(15, 23, 42, 0.45);
        }

        .imv-modal.is-open {
            display: flex;
        }

        .imv-dialog {
            width: min(920px, 100%);
            max-height: min(86vh, 760px);
            display: flex;
            flex-direction: column;
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-md);
            background: var(--inv-surface);
            color: var(--inv-text);
            box-shadow: var(--inv-shadow-md);
            overflow: hidden;
        }

        .imv-dialog-head {
            padding: 14px 15px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            border-bottom: 1px solid var(--inv-border);
            background: var(--inv-surface-soft);
        }

        .imv-dialog-head h3 {
            margin: 0;
            color: var(--inv-text);
            font-size: 17px;
            font-weight: 600;
        }

        .imv-dialog-head p {
            margin: 4px 0 0;
            color: var(--inv-muted);
            font-size: 12px;
            font-weight: 500;
            line-height: 1.45;
        }

        .imv-form {
            padding: 15px;
            overflow: auto;
            display: grid;
            gap: 12px;
        }

        .imv-form-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 11px;
        }

        .imv-field {
            min-width: 0;
            display: grid;
            gap: 6px;
        }

        .imv-field.full { grid-column: 1 / -1; }
        .imv-field.half { grid-column: span 2; }

        .imv-field label {
            color: var(--inv-text-soft);
            font-size: 12px;
            font-weight: 600;
        }

        .imv-field input,
        .imv-field select,
        .imv-field textarea {
            width: 100%;
            min-height: 38px;
            border: 1px solid var(--inv-control-border);
            border-radius: var(--inv-radius-sm);
            background: var(--inv-surface);
            color: var(--inv-text);
            padding: 9px 10px;
            outline: 0;
            font-size: 13px;
            font-weight: 500;
        }

        .imv-field textarea {
            min-height: 78px;
            resize: vertical;
        }

        .imv-check {
            min-height: 38px;
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-sm);
            padding: 9px 10px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--inv-surface-soft);
            color: var(--inv-text-soft);
            font-size: 12px;
            font-weight: 600;
        }

        .imv-check input {
            width: auto;
            min-height: 0;
        }

        .imv-form-section {
            grid-column: 1 / -1;
            padding: 4px 0 0;
            color: var(--inv-text);
            font-size: 13px;
            font-weight: 600;
        }

        .imv-form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            flex-wrap: wrap;
            padding-top: 2px;
        }

        @media (max-width: 980px) {
            .imv-row {
                grid-template-columns: minmax(0, 1fr);
                align-items: start;
            }

            .imv-row-actions {
                justify-content: flex-start;
                min-width: 0;
            }
        }

        @media (max-width: 760px) {
            .imv-hero {
                grid-template-columns: 1fr;
                padding: 14px;
            }

            .imv-actions {
                justify-content: stretch;
            }

            .imv-actions .imv-btn {
                flex: 1 1 auto;
            }

            .imv-toolbar,
            .imv-toolbar.has-filters,
            .imv-form-grid {
                grid-template-columns: 1fr;
            }

            .imv-field.half,
            .imv-field.full {
                grid-column: auto;
            }

            .imv-row-title strong,
            .imv-row-title span,
            .imv-data,
            .imv-data strong {
                white-space: normal;
            }

            .imv-dialog {
                max-height: 90vh;
            }
        }

        @media (max-width: 430px) {
            .imv-card-body,
            .imv-hero,
            .imv-form {
                padding: 12px;
            }

            .imv-form-actions .imv-btn,
            .imv-actions .imv-btn {
                width: 100%;
            }
        }
    </style>

    <script type="application/json" data-imv-config><?= json_encode($config, $jsonFlags) ?></script>

    <div class="imv-hero">
        <div>
            <span class="imv-kicker"><i data-lucide="<?= inventory_master_attr($config['icon']) ?>"></i><?= esc($config['kicker']) ?></span>
            <h1><?= esc($config['title']) ?></h1>
            <p><?= esc($config['subtitle']) ?></p>
            <div class="imv-context">
                <span class="imv-chip blue"><i data-lucide="building-2"></i><?= esc($brandName) ?></span>
                <span class="imv-chip green"><i data-lucide="map-pin"></i><?= esc($branchName) ?></span>
            </div>
        </div>
        <div class="imv-actions">
            <button type="button" class="imv-btn" data-imv-reload><i data-lucide="refresh-cw"></i>Reload</button>
            <button type="button" class="imv-btn" data-imv-export><i data-lucide="download"></i>Export</button>
            <?php if (!empty($config['save_endpoint'])) : ?>
                <button type="button" class="imv-btn imv-btn-primary" data-imv-add><i data-lucide="plus"></i><?= esc($config['add_label']) ?></button>
            <?php endif; ?>
        </div>
    </div>

    <div class="imv-alert" data-imv-alert></div>
    <div class="imv-summary" data-imv-summary></div>

    <section class="imv-card">
        <div class="imv-card-head">
            <div>
                <h2><?= esc($config['list_title']) ?></h2>
                <small><?= esc($config['list_note']) ?></small>
            </div>
            <span class="imv-chip slate" data-imv-count>0 records</span>
        </div>
        <div class="imv-card-body">
            <div class="imv-toolbar <?= !empty($config['filters']) ? 'has-filters' : '' ?>">
                <label class="imv-search">
                    <i data-lucide="search"></i>
                    <input type="search" data-imv-search placeholder="<?= inventory_master_attr($config['search_placeholder']) ?>">
                </label>

                <?php foreach ((array) $config['filters'] as $filter) : ?>
                    <label class="imv-filter">
                        <select
                            data-imv-filter="<?= inventory_master_attr($filter['key'] ?? '') ?>"
                            <?php if (!empty($filter['source'])) : ?>data-option-source="<?= inventory_master_attr($filter['source']) ?>"<?php endif; ?>
                            <?php if (!empty($filter['value_key'])) : ?>data-option-value="<?= inventory_master_attr($filter['value_key']) ?>"<?php endif; ?>
                            <?php if (!empty($filter['label_fields']) && is_array($filter['label_fields'])) : ?>data-option-label-fields="<?= inventory_master_attr(implode('|', $filter['label_fields'])) ?>"<?php endif; ?>
                            data-option-empty="<?= inventory_master_attr($filter['empty'] ?? 'All') ?>"
                        >
                            <?php if (empty($filter['source'])) : ?>
                                <option value=""><?= esc($filter['empty'] ?? 'All') ?></option>
                                <?= inventory_master_static_options((array) ($filter['options'] ?? array())) ?>
                            <?php endif; ?>
                        </select>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="imv-list" data-imv-list>
                <div class="imv-empty">Loading records...</div>
            </div>
        </div>
    </section>

    <?php if (!empty($config['save_endpoint'])) : ?>
        <div class="imv-modal" data-imv-modal aria-hidden="true">
            <div class="imv-dialog" role="dialog" aria-modal="true">
                <div class="imv-dialog-head">
                    <div>
                        <h3 data-imv-modal-title><?= esc($config['modal_add_title']) ?></h3>
                        <p><?= esc($config['modal_note'] ?? 'Fill the required details and save.') ?></p>
                    </div>
                    <button type="button" class="imv-mini" data-imv-close aria-label="Close"><i data-lucide="x"></i></button>
                </div>

                <form class="imv-form" data-imv-form>
                    <input type="hidden" name="id">
                    <div class="imv-form-grid">
                        <?php foreach ((array) $config['fields'] as $field) : ?>
                            <?php
                                $fieldType = isset($field['type']) ? (string) $field['type'] : 'text';
                                $fieldName = isset($field['name']) ? (string) $field['name'] : '';
                                $fieldLabel = isset($field['label']) ? (string) $field['label'] : $fieldName;
                                $fieldClass = 'imv-field';
                                if (!empty($field['width'])) {
                                    $fieldClass .= ' ' . preg_replace('/[^a-z0-9\-]/i', '', (string) $field['width']);
                                }
                            ?>

                            <?php if ($fieldType === 'section') : ?>
                                <div class="imv-form-section"><?= esc($fieldLabel) ?></div>
                            <?php elseif ($fieldType === 'checkbox') : ?>
                                <div class="<?= inventory_master_attr($fieldClass) ?>">
                                    <label>&nbsp;</label>
                                    <label class="imv-check">
                                        <input type="checkbox" name="<?= inventory_master_attr($fieldName) ?>" value="1" <?= !empty($field['default']) ? 'checked' : '' ?>>
                                        <?= esc($fieldLabel) ?>
                                    </label>
                                </div>
                            <?php else : ?>
                                <div class="<?= inventory_master_attr($fieldClass) ?>">
                                    <label><?= esc($fieldLabel) ?><?= !empty($field['required']) ? ' *' : '' ?></label>

                                    <?php if ($fieldType === 'textarea') : ?>
                                        <textarea
                                            name="<?= inventory_master_attr($fieldName) ?>"
                                            placeholder="<?= inventory_master_attr($field['placeholder'] ?? '') ?>"
                                            <?= !empty($field['required']) ? 'required' : '' ?>
                                        ></textarea>
                                    <?php elseif ($fieldType === 'select') : ?>
                                        <select
                                            name="<?= inventory_master_attr($fieldName) ?>"
                                            <?= !empty($field['required']) ? 'required' : '' ?>
                                            <?php if (!empty($field['source'])) : ?>data-option-source="<?= inventory_master_attr($field['source']) ?>"<?php endif; ?>
                                            <?php if (!empty($field['value_key'])) : ?>data-option-value="<?= inventory_master_attr($field['value_key']) ?>"<?php endif; ?>
                                            <?php if (!empty($field['label_fields']) && is_array($field['label_fields'])) : ?>data-option-label-fields="<?= inventory_master_attr(implode('|', $field['label_fields'])) ?>"<?php endif; ?>
                                            <?php if (!empty($field['filter_by']) && is_array($field['filter_by'])) : ?>data-filter-source-field="<?= inventory_master_attr($field['filter_by']['source_field'] ?? '') ?>" data-filter-option-field="<?= inventory_master_attr($field['filter_by']['option_field'] ?? '') ?>"<?php endif; ?>
                                            data-option-empty="<?= inventory_master_attr($field['empty'] ?? 'Select') ?>"
                                        >
                                            <?php if (empty($field['source'])) : ?>
                                                <option value=""><?= esc($field['empty'] ?? 'Select') ?></option>
                                                <?= inventory_master_static_options((array) ($field['options'] ?? array())) ?>
                                            <?php endif; ?>
                                        </select>
                                    <?php else : ?>
                                        <input
                                            type="<?= inventory_master_attr($fieldType) ?>"
                                            name="<?= inventory_master_attr($fieldName) ?>"
                                            placeholder="<?= inventory_master_attr($field['placeholder'] ?? '') ?>"
                                            <?= isset($field['step']) ? 'step="' . inventory_master_attr($field['step']) . '"' : '' ?>
                                            <?= isset($field['min']) ? 'min="' . inventory_master_attr($field['min']) . '"' : '' ?>
                                            <?= !empty($field['required']) ? 'required' : '' ?>
                                        >
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>

                    <div class="imv-form-actions">
                        <button type="button" class="imv-btn" data-imv-reset><i data-lucide="rotate-ccw"></i>Reset</button>
                        <button type="button" class="imv-btn" data-imv-close>Cancel</button>
                        <button type="submit" class="imv-btn imv-btn-primary"><i data-lucide="save"></i>Save</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <script>
        (function () {
            'use strict';

            var script = document.currentScript;
            var root = script ? script.closest('.inv-master-view') : null;

            if (!root || root.getAttribute('data-imv-ready') === '1') {
                return;
            }

            root.setAttribute('data-imv-ready', '1');

            var configNode = root.querySelector('[data-imv-config]');
            var config = {};

            try {
                config = JSON.parse(configNode ? configNode.textContent : '{}') || {};
            } catch (e) {
                config = {};
            }

            var state = {
                rows: [],
                filtered: [],
                dropdowns: {},
                search: '',
                filters: {}
            };

            function qs(selector) {
                return root.querySelector(selector);
            }

            function qsa(selector) {
                return Array.prototype.slice.call(root.querySelectorAll(selector));
            }

            function esc(value) {
                return String(value === null || value === undefined ? '' : value)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function icons() {
                if (window.lucide && typeof window.lucide.createIcons === 'function') {
                    window.lucide.createIcons();
                }
            }

            function api(path) {
                var base = root.getAttribute('data-api-base') || '';
                var query = root.getAttribute('data-api-query') || '';
                var url = base.replace(/\/$/, '') + '/' + String(path || '').replace(/^\//, '');

                if (query) {
                    url += '?' + query;
                }

                return url;
            }

            function request(path, options) {
                options = options || {};
                options.headers = options.headers || {};
                options.headers['X-Requested-With'] = 'XMLHttpRequest';

                if (options.body && !options.headers['Content-Type']) {
                    options.headers['Content-Type'] = 'application/json';
                }

                options.credentials = 'same-origin';

                return fetch(api(path), options).then(function (response) {
                    return response.json().then(function (json) {
                        if (!response.ok || !json.success) {
                            throw new Error(json.message || 'Request failed.');
                        }

                        return json.data;
                    });
                });
            }

            function toast(message, type) {
                var el = qs('[data-imv-alert]');
                if (!el) {
                    return;
                }

                el.className = 'imv-alert show ' + (type === 'error' ? 'error' : 'success');
                el.textContent = message;

                window.clearTimeout(toast.timer);
                toast.timer = window.setTimeout(function () {
                    el.className = 'imv-alert';
                    el.textContent = '';
                }, 3200);
            }

            function labelize(value) {
                return String(value || '-').replace(/_/g, ' ').replace(/\b\w/g, function (c) {
                    return c.toUpperCase();
                });
            }

            function qty(value) {
                return Number(value || 0).toLocaleString('en-IN', { maximumFractionDigits: 3 }).replace(/\.?0+$/, '');
            }

            function money(value) {
                return Number(value || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 });
            }

            function formatDate(value) {
                if (!value) {
                    return '-';
                }

                return String(value).slice(0, 10);
            }

            function formatValue(value, format) {
                if (format === 'qty') {
                    return qty(value);
                }

                if (format === 'money') {
                    return money(value);
                }

                if (format === 'date') {
                    return formatDate(value);
                }

                if (format === 'label') {
                    return labelize(value);
                }

                if (format === 'yesno') {
                    return Number(value || 0) === 1 ? 'Yes' : 'No';
                }

                return value === null || value === undefined || value === '' ? '-' : String(value);
            }

            function getValue(row, key) {
                return row && key ? row[key] : '';
            }

            function labelFromFields(row, fields) {
                var parts = [];

                (fields || []).forEach(function (field) {
                    var value = getValue(row, field);
                    if (value !== null && value !== undefined && String(value) !== '') {
                        parts.push(String(value));
                    }
                });

                return parts.length ? parts.join(' · ') : '-';
            }

            function findRow(id) {
                var match = null;
                state.rows.forEach(function (row) {
                    if (Number(row.id) === Number(id)) {
                        match = row;
                    }
                });
                return match;
            }

            function findDropdownRow(source, id) {
                var match = null;
                (state.dropdowns[source] || []).forEach(function (row) {
                    if (Number(row.id) === Number(id)) {
                        match = row;
                    }
                });
                return match;
            }

            function optionHtml(rows, emptyLabel, valueKey, labelFields) {
                var html = emptyLabel ? '<option value="">' + esc(emptyLabel) + '</option>' : '';

                rows.forEach(function (row) {
                    html += '<option value="' + esc(getValue(row, valueKey || 'id')) + '">' + esc(labelFromFields(row, labelFields || ['name'])) + '</option>';
                });

                return html;
            }

            function filteredOptionRows(select) {
                var source = select.getAttribute('data-option-source') || '';
                var rows = state.dropdowns[source] || [];
                var sourceField = select.getAttribute('data-filter-source-field') || '';
                var optionField = select.getAttribute('data-filter-option-field') || '';
                var form = qs('[data-imv-form]');
                var sourceControl;
                var selectedValue;

                if (sourceField && optionField && form && form.elements[sourceField]) {
                    sourceControl = form.elements[sourceField];
                    selectedValue = sourceControl.value || '';

                    if (selectedValue !== '') {
                        rows = rows.filter(function (row) {
                            return String(row[optionField]) === String(selectedValue);
                        });
                    }
                }

                return rows;
            }

            function populateDynamicSelects() {
                qsa('select[data-option-source]').forEach(function (select) {
                    var current = select.value;
                    var valueKey = select.getAttribute('data-option-value') || 'id';
                    var labelFields = (select.getAttribute('data-option-label-fields') || '').split('|').filter(Boolean);
                    var emptyLabel = select.getAttribute('data-option-empty') || 'Select';
                    var rows = filteredOptionRows(select);

                    select.innerHTML = optionHtml(rows, emptyLabel, valueKey, labelFields);

                    if (current !== '') {
                        select.value = current;
                    }

                    if (select.value !== current && current !== '') {
                        select.value = '';
                    }
                });
            }

            function resetForm() {
                var form = qs('[data-imv-form]');
                var title = qs('[data-imv-modal-title]');

                if (!form) {
                    return;
                }

                form.reset();
                if (form.elements.id) {
                    form.elements.id.value = '';
                }

                Object.keys(config.default_values || {}).forEach(function (key) {
                    if (!form.elements[key]) {
                        return;
                    }

                    form.elements[key].value = config.default_values[key];
                });

                qsa('input[type="date"][data-default-today], input[name="opening_date"]').forEach(function (input) {
                    if (!input.value) {
                        input.value = new Date().toISOString().slice(0, 10);
                    }
                });

                populateDynamicSelects();

                if (title) {
                    title.textContent = config.modal_add_title || 'Add Record';
                }
            }

            function setFieldValue(control, value) {
                if (!control) {
                    return;
                }

                if (control.type === 'checkbox') {
                    control.checked = Number(value || 0) === 1;
                    return;
                }

                control.value = value === null || value === undefined ? '' : value;
            }

            function fillForm(row) {
                var form = qs('[data-imv-form]');
                var title = qs('[data-imv-modal-title]');

                if (!form || !row) {
                    return;
                }

                resetForm();

                Array.prototype.forEach.call(form.elements, function (control) {
                    if (!control.name || row[control.name] === undefined) {
                        return;
                    }

                    setFieldValue(control, row[control.name]);
                });

                populateDynamicSelects();

                Array.prototype.forEach.call(form.elements, function (control) {
                    if (!control.name || row[control.name] === undefined) {
                        return;
                    }

                    setFieldValue(control, row[control.name]);
                });

                if (title) {
                    title.textContent = config.modal_edit_title || 'Edit Record';
                }
            }

            function openModal() {
                var modal = qs('[data-imv-modal]');
                if (!modal) {
                    return;
                }

                modal.classList.add('is-open');
                modal.setAttribute('aria-hidden', 'false');
                icons();
            }

            function closeModal() {
                var modal = qs('[data-imv-modal]');
                if (!modal) {
                    return;
                }

                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
            }

            function formPayload() {
                var form = qs('[data-imv-form]');
                var data = {};

                if (!form) {
                    return data;
                }

                Array.prototype.forEach.call(form.elements, function (control) {
                    if (!control.name) {
                        return;
                    }

                    if (control.type === 'checkbox') {
                        data[control.name] = control.checked ? 1 : 0;
                    } else {
                        data[control.name] = control.value;
                    }
                });

                return data;
            }

            function renderSummary() {
                var wrap = qs('[data-imv-summary]');
                var html = '';
                var stats = config.stats || [];

                if (!stats.length) {
                    stats = [
                        { label: 'Total', type: 'count' },
                        { label: 'Active', type: 'count_by', key: 'status', value: 'active' },
                        { label: 'Inactive', type: 'count_by', key: 'status', value: 'inactive' }
                    ];
                }

                stats.forEach(function (stat) {
                    var value = 0;

                    if (stat.type === 'sum') {
                        state.rows.forEach(function (row) {
                            value += Number(row[stat.key] || 0);
                        });
                    } else if (stat.type === 'count_by') {
                        state.rows.forEach(function (row) {
                            if (String(row[stat.key]) === String(stat.value)) {
                                value += 1;
                            }
                        });
                    } else {
                        value = state.rows.length;
                    }

                    html += '<div class="imv-stat"><span>' + esc(stat.label || 'Total') + '</span><strong>' + esc(formatValue(value, stat.format || '')) + '</strong></div>';
                });

                if (wrap) {
                    wrap.innerHTML = html;
                }
            }

            function passesFilters(row) {
                var text;
                var ok = true;

                if (state.search) {
                    text = (config.search_fields || []).map(function (field) {
                        return getValue(row, field);
                    }).join(' ').toLowerCase();

                    ok = text.indexOf(state.search.toLowerCase()) !== -1;
                }

                if (!ok) {
                    return false;
                }

                (config.filters || []).forEach(function (filter) {
                    var key = filter.key || '';
                    var rowKey = filter.row_key || key;
                    var selected = state.filters[key] || '';

                    if (selected !== '' && String(getValue(row, rowKey)) !== String(selected)) {
                        ok = false;
                    }
                });

                return ok;
            }

            function renderRows() {
                var list = qs('[data-imv-list]');
                var count = qs('[data-imv-count]');
                var html = '';

                state.filtered = state.rows.filter(passesFilters);

                if (count) {
                    count.textContent = state.filtered.length + ' records';
                }

                if (!state.filtered.length) {
                    if (list) {
                        list.innerHTML = '<div class="imv-empty">No records found</div>';
                    }
                    icons();
                    return;
                }

                state.filtered.forEach(function (row) {
                    var status = String(getValue(row, config.badge_field || 'status') || 'active');
                    var chipClass = status === (config.badge_active_value || 'active') ? 'green' : 'amber';
                    var metas = '';
                    var actions = '';

                    (config.meta || []).forEach(function (meta) {
                        metas += '<div class="imv-data">' + esc(meta.label || '') + '<strong>' + esc(formatValue(getValue(row, meta.key), meta.format || '')) + '</strong></div>';
                    });

                    if (config.can_edit !== false && config.save_endpoint) {
                        actions += '<button type="button" class="imv-mini" data-imv-edit="' + esc(row.id) + '" title="Edit"><i data-lucide="pencil"></i></button>';
                    }

                    if (config.can_toggle !== false && config.toggle_endpoint) {
                        actions += '<button type="button" class="imv-mini" data-imv-toggle="' + esc(row.id) + '" title="Change status"><i data-lucide="power"></i></button>';
                    }

                    html += '' +
                        '<article class="imv-row">' +
                            '<div class="imv-row-main">' +
                                '<span class="imv-row-icon ' + esc(config.row_icon_color || 'blue') + '"><i data-lucide="' + esc(config.row_icon || config.icon || 'database') + '"></i></span>' +
                                '<div class="imv-row-title"><strong>' + esc(formatValue(getValue(row, config.title_field), config.title_format || '')) + '</strong><span>' + esc(formatValue(getValue(row, config.subtitle_field), config.subtitle_format || '')) + '</span></div>' +
                            '</div>' +
                            '<div class="imv-row-meta">' + metas + '<span class="imv-chip ' + chipClass + '">' + esc(labelize(status)) + '</span></div>' +
                            '<div class="imv-row-actions">' + actions + '</div>' +
                        '</article>';
                });

                if (list) {
                    list.innerHTML = html;
                }

                icons();
            }

            function load() {
                var list = qs('[data-imv-list]');
                var calls = [];

                if (list) {
                    list.innerHTML = '<div class="imv-empty">Loading records...</div>';
                }

                if (config.dropdowns) {
                    calls.push(request('dropdowns'));
                } else {
                    calls.push(Promise.resolve({}));
                }

                calls.push(request(config.list_endpoint));

                Promise.all(calls).then(function (result) {
                    state.dropdowns = result[0] || {};
                    state.rows = result[1] || [];
                    populateDynamicSelects();
                    renderSummary();
                    renderRows();
                }).catch(function (error) {
                    if (list) {
                        list.innerHTML = '<div class="imv-empty">' + esc(error.message || 'Unable to load records') + '</div>';
                    }
                    toast(error.message || 'Unable to load records', 'error');
                });
            }

            function exportCsv() {
                var rows = state.filtered.length ? state.filtered : state.rows;
                var keys;
                var text;
                var blob;
                var link;

                if (!rows.length) {
                    toast('No records to export.', 'error');
                    return;
                }

                keys = Object.keys(rows[0]);
                text = keys.join(',') + '\n';

                rows.forEach(function (row) {
                    text += keys.map(function (key) {
                        return '"' + String(row[key] === null || row[key] === undefined ? '' : row[key]).replace(/"/g, '""') + '"';
                    }).join(',') + '\n';
                });

                blob = new Blob([text], { type: 'text/csv;charset=utf-8;' });
                link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = config.export_name || 'inventory_master_records.csv';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            }

            root.addEventListener('input', function (event) {
                if (event.target.matches('[data-imv-search]')) {
                    state.search = event.target.value || '';
                    renderRows();
                }
            });

            root.addEventListener('change', function (event) {
                var target = event.target;
                var filterKey;
                var form = qs('[data-imv-form]');
                var item;

                if (target.matches('[data-imv-filter]')) {
                    filterKey = target.getAttribute('data-imv-filter') || '';
                    state.filters[filterKey] = target.value || '';
                    renderRows();
                    return;
                }

                if (form && target.form === form) {
                    populateDynamicSelects();

                    if (target.name === 'item_id' && form.elements.unit_cost) {
                        item = findDropdownRow('items', target.value);
                        if (item && (form.elements.unit_cost.value === '' || Number(form.elements.unit_cost.value) === 0)) {
                            form.elements.unit_cost.value = item.standard_cost || 0;
                        }
                    }
                }
            });

            root.addEventListener('click', function (event) {
                var button = event.target.closest('button');
                var id;
                var row;

                if (!button || !root.contains(button)) {
                    return;
                }

                if (button.matches('[data-imv-add]')) {
                    resetForm();
                    openModal();
                    return;
                }

                if (button.matches('[data-imv-edit]')) {
                    id = button.getAttribute('data-imv-edit');
                    row = findRow(id);
                    fillForm(row);
                    openModal();
                    return;
                }

                if (button.matches('[data-imv-toggle]')) {
                    id = button.getAttribute('data-imv-toggle');
                    request(config.toggle_endpoint, {
                        method: 'POST',
                        body: JSON.stringify({ id: id })
                    }).then(function () {
                        toast('Status updated.');
                        load();
                    }).catch(function (error) {
                        toast(error.message, 'error');
                    });
                    return;
                }

                if (button.matches('[data-imv-reload]')) {
                    load();
                    return;
                }

                if (button.matches('[data-imv-export]')) {
                    exportCsv();
                    return;
                }

                if (button.matches('[data-imv-reset]')) {
                    resetForm();
                    return;
                }

                if (button.matches('[data-imv-close]')) {
                    closeModal();
                }
            });

            root.addEventListener('click', function (event) {
                if (event.target.matches('[data-imv-modal]')) {
                    closeModal();
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    closeModal();
                }
            });

            if (qs('[data-imv-form]')) {
                qs('[data-imv-form]').addEventListener('submit', function (event) {
                    event.preventDefault();

                    request(config.save_endpoint, {
                        method: 'POST',
                        body: JSON.stringify(formPayload())
                    }).then(function () {
                        toast('Saved successfully.');
                        closeModal();
                        resetForm();
                        load();
                    }).catch(function (error) {
                        toast(error.message, 'error');
                    });
                });
            }

            load();
            icons();
        }());
    </script>
</section>
