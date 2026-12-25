<?php

namespace App\Services\Sales;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Sales\SalesBaseModel;

/**
 * Templates control document structure. Themes control colours and type.
 * PHP 7.4 compatible. Not a WYSIWYG designer.
 */
class SalesDocumentLayoutService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->access = new SalesAccessService();
        try {
            (new SalesCrmSchemaInstaller($this->model->db()))->ensureDocumentDocumentsSchema();
        } catch (\Throwable $e) {
        }
    }

    public function listThemes(array $context): array
    {
        $this->assertView($context);
        $this->seedDefaults($context);
        if (!$this->model->tableExists('sales_document_themes')) {
            return array('items' => array($this->themeDto($this->fallbackTheme())));
        }
        $b = $this->model->db()->table('sales_document_themes');
        $this->model->applyTenant($b, $context);
        $b->orderBy('is_default', 'DESC')->orderBy('id', 'ASC');
        $items = array();
        foreach ($b->get()->getResultArray() as $row) {
            $items[] = $this->themeDto($row);
        }
        return array('items' => $items);
    }

    public function saveTheme(array $context, array $payload): array
    {
        $this->assertManage($context);
        if (!$this->model->tableExists('sales_document_themes')) {
            throw new \RuntimeException('Document theme table is not installed.');
        }
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Theme name is required.');
        }
        $id = (int) ($payload['id'] ?? 0);
        $row = array(
            'name' => $name,
            'primary_color' => $this->color($payload['primary_color'] ?? '#1f2a44'),
            'accent_color' => $this->color($payload['accent_color'] ?? '#1d4ed8'),
            'banner_color' => $this->color($payload['banner_color'] ?? '#1f2a44'),
            'text_color' => $this->color($payload['text_color'] ?? '#0f172a'),
            'background_color' => $this->color($payload['background_color'] ?? '#ffffff'),
            'font_family' => $this->clip((string) ($payload['font_family'] ?? 'Arial, Helvetica, sans-serif'), 80),
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if (!empty($payload['is_default'])) {
            $this->clearDefaultTheme($context);
            $row['is_default'] = 1;
        }
        if ($id > 0) {
            $this->model->db()->table('sales_document_themes')->where('id', $id)->update($row);
        } else {
            $row['company_id'] = $this->model->companyId($context);
            $row['brand_id'] = $this->model->brandId($context);
            $row['is_default'] = !empty($payload['is_default']) ? 1 : 0;
            $row['created_by'] = $this->model->userId($context);
            $row['created_at'] = date('Y-m-d H:i:s');
            $this->model->db()->table('sales_document_themes')->insert($row);
            $id = (int) $this->model->db()->insertID();
        }
        $saved = $this->model->db()->table('sales_document_themes')->where('id', $id)->get()->getRowArray();
        return $this->themeDto($saved ?: $row);
    }

    public function listTemplates(array $context, $entity = ''): array
    {
        $this->assertView($context);
        $this->seedDefaults($context);
        $entity = $this->entity($entity);
        if (!$this->model->tableExists('sales_document_templates')) {
            return array('entity' => $entity, 'items' => array($this->templateDto($this->fallbackTemplate($entity))), 'kinds' => $this->templateKinds());
        }
        $b = $this->model->db()->table('sales_document_templates');
        $this->model->applyTenant($b, $context);
        if ($entity !== '') {
            $b->where('entity_type', $entity);
        }
        $b->orderBy('entity_type', 'ASC')->orderBy('is_default', 'DESC')->orderBy('id', 'ASC');
        $items = array();
        foreach ($b->get()->getResultArray() as $row) {
            $items[] = $this->templateDto($row);
        }
        return array('entity' => $entity, 'items' => $items, 'kinds' => $this->templateKinds());
    }

    /**
     * Section presets. Applying one changes presentation only. Totals stay on the quotation snapshot.
     *
     * @return array<int,array<string,mixed>>
     */
    public function templateKinds()
    {
        return array(
            array('key' => 'standard', 'name' => 'Standard business quotation', 'sections' => array('header', 'description', 'items', 'totals', 'terms', 'footer')),
            array('key' => 'technical', 'name' => 'Detailed technical quotation', 'sections' => array('header', 'description', 'custom_fields', 'items', 'totals', 'terms', 'footer')),
            array('key' => 'manufacturing', 'name' => 'Manufacturing quotation', 'sections' => array('header', 'description', 'custom_fields', 'items', 'totals', 'terms', 'footer')),
            array('key' => 'service', 'name' => 'Service quotation', 'sections' => array('header', 'description', 'items', 'totals', 'terms', 'footer')),
            array('key' => 'branded', 'name' => 'Branded quotation', 'sections' => array('header', 'description', 'custom_fields', 'items', 'totals', 'terms', 'footer')),
        );
    }

    public function saveTemplate(array $context, array $payload): array
    {
        $this->assertManage($context);
        if (!$this->model->tableExists('sales_document_templates')) {
            throw new \RuntimeException('Document template table is not installed.');
        }
        $entity = $this->entity((string) ($payload['entity_type'] ?? $payload['entity'] ?? 'quote'));
        if ($entity === '') {
            $entity = 'quote';
        }
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Template name is required.');
        }
        $id = (int) ($payload['id'] ?? 0);
        $row = array(
            'entity_type' => $entity,
            'name' => $name,
            'theme_id' => (int) ($payload['theme_id'] ?? 0) ?: null,
            'show_banner' => $this->on($payload, 'show_banner', 1),
            'show_buyer' => $this->on($payload, 'show_buyer', 1),
            'show_items' => $this->on($payload, 'show_items', 1),
            'show_totals' => $this->on($payload, 'show_totals', 1),
            'show_terms' => $this->on($payload, 'show_terms', 1),
            'show_custom_fields' => $this->on($payload, 'show_custom_fields', 1),
            'show_footer' => $this->on($payload, 'show_footer', 1),
            'footer_text' => $this->clip((string) ($payload['footer_text'] ?? ''), 255),
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if (array_key_exists('layout_key', $payload)) {
            $row['layout_key'] = $this->layoutKey($payload['layout_key']);
        }
        if (array_key_exists('logo_path', $payload) || array_key_exists('logo_url', $payload)) {
            $row['logo_path'] = $this->clip((string) ($payload['logo_path'] ?? ($payload['logo_url'] ?? '')), 255);
        }
        if (array_key_exists('pdf_path', $payload) || array_key_exists('pdf_url', $payload)) {
            $row['pdf_path'] = $this->clip((string) ($payload['pdf_path'] ?? ($payload['pdf_url'] ?? '')), 255);
        }
        if (array_key_exists('config', $payload) || array_key_exists('config_json', $payload)) {
            $cfg = $payload['config'] ?? $payload['config_json'];
            if (is_array($cfg)) {
                $row['config_json'] = json_encode($cfg);
            } else {
                $row['config_json'] = (string) $cfg;
            }
        }
        if (array_key_exists('sales_type', $payload)) {
            $row['sales_type'] = $this->clip((string) $payload['sales_type'], 80) ?: null;
        }
        if (!empty($payload['is_default'])) {
            $this->clearDefaultTemplate($context, $entity);
            $row['is_default'] = 1;
        }
        if ($id > 0) {
            $this->model->db()->table('sales_document_templates')->where('id', $id)->update($row);
        } else {
            $row['company_id'] = $this->model->companyId($context);
            $row['brand_id'] = $this->model->brandId($context);
            $row['is_default'] = !empty($payload['is_default']) ? 1 : 0;
            $row['created_by'] = $this->model->userId($context);
            $row['created_at'] = date('Y-m-d H:i:s');
            $this->model->db()->table('sales_document_templates')->insert($row);
            $id = (int) $this->model->db()->insertID();
        }
        $saved = $this->model->db()->table('sales_document_templates')->where('id', $id)->get()->getRowArray();
        return $this->templateDto($saved ?: $row);
    }

    public function apply(array $context, array $payload): array
    {
        $this->assertManage($context);
        $this->seedDefaults($context);
        $entity = $this->entity((string) ($payload['entity_type'] ?? $payload['entity'] ?? 'quote')) ?: 'quote';
        $templateId = (int) ($payload['template_id'] ?? 0);
        $themeId = (int) ($payload['theme_id'] ?? 0);
        $logo = trim((string) ($payload['logo_path'] ?? ($payload['logo_url'] ?? '')));
        $pdf = trim((string) ($payload['pdf_path'] ?? ($payload['pdf_url'] ?? '')));
        if ($logo !== '' || $pdf !== '') {
            $files = array('updated_at' => date('Y-m-d H:i:s'));
            if ($logo !== '') {
                $files['logo_path'] = $this->clip($logo, 255);
            }
            if ($pdf !== '') {
                $files['pdf_path'] = $this->clip($pdf, 255);
            }
            $all = $this->model->db()->table('sales_document_templates');
            $this->model->applyTenant($all, $context);
            $all->update($files);
        }
        if ($templateId > 0) {
            $this->clearDefaultTemplate($context, $entity);
            $update = array(
                'is_default' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            );
            if ($themeId > 0) {
                $update['theme_id'] = $themeId;
            }
            if ($logo !== '') {
                $update['logo_path'] = $this->clip($logo, 255);
            }
            if ($pdf !== '') {
                $update['pdf_path'] = $this->clip($pdf, 255);
            }
            $tb = $this->model->db()->table('sales_document_templates');
            $this->model->applyTenant($tb, $context);
            $tb->where('id', $templateId)->update($update);
        } elseif ($themeId > 0 || $logo !== '' || $pdf !== '') {
            $current = $this->model->db()->table('sales_document_templates');
            $this->model->applyTenant($current, $context);
            $found = $current->where('entity_type', $entity)->orderBy('is_default', 'DESC')->get()->getRowArray();
            if ($found) {
                $update = array('updated_at' => date('Y-m-d H:i:s'));
                if ($themeId > 0) {
                    $update['theme_id'] = $themeId;
                }
                if ($logo !== '') {
                    $update['logo_path'] = $this->clip($logo, 255);
                }
                if ($pdf !== '') {
                    $update['pdf_path'] = $this->clip($pdf, 255);
                }
                $this->model->db()->table('sales_document_templates')->where('id', (int) $found['id'])->update($update);
                $templateId = (int) $found['id'];
            }
        }
        if ($themeId > 0) {
            $this->clearDefaultTheme($context);
            $th = $this->model->db()->table('sales_document_themes');
            $this->model->applyTenant($th, $context);
            $th->where('id', $themeId)->update(array(
                'is_default' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        }
        return $this->preview($context, array(
            'entity_type' => $entity,
            'template_id' => $templateId,
            'theme_id' => $themeId,
        ));
    }

    public function preview(array $context, array $payload = array()): array
    {
        $this->assertView($context);
        $this->seedDefaults($context);
        $entity = $this->entity((string) ($payload['entity_type'] ?? $payload['entity'] ?? 'quote')) ?: 'quote';
        $templateId = (int) ($payload['template_id'] ?? 0);
        $themeId = (int) ($payload['theme_id'] ?? 0);
        $bundle = $this->bundleForRow($entity, array(
            'company_id' => $this->model->companyId($context),
            'brand_id' => $this->model->brandId($context),
            'template_id' => $templateId,
            'theme_id' => $themeId,
        ));
        $template = $bundle['template'];
        $theme = $bundle['theme'];
        if (($template['logo_url'] ?? '') === '' || ($template['pdf_url'] ?? '') === '') {
            $any = $this->model->db()->table('sales_document_templates');
            $this->model->applyTenant($any, $context);
            foreach ($any->orderBy('id', 'DESC')->get()->getResultArray() as $foundLogo) {
                if (($template['logo_url'] ?? '') === '' && !empty($foundLogo['logo_path'])) {
                    $template['logo_path'] = $foundLogo['logo_path'];
                    $template['logo_url'] = $this->publicUrl($foundLogo['logo_path']);
                }
                if (($template['pdf_url'] ?? '') === '' && !empty($foundLogo['pdf_path'])) {
                    $template['pdf_path'] = $foundLogo['pdf_path'];
                    $template['pdf_url'] = $this->publicUrl($foundLogo['pdf_path']);
                }
                if (($template['logo_url'] ?? '') !== '' && ($template['pdf_url'] ?? '') !== '') {
                    break;
                }
            }
        }
        $labels = array('quote' => 'Quotation', 'proforma' => 'Proforma Invoice', 'invoice' => 'Tax Invoice');
        $kind = $labels[$entity] ?? 'Quotation';
        $number = $entity === 'invoice' ? 'INV-SAMPLE' : ($entity === 'proforma' ? 'PI-SAMPLE' : 'QT-SAMPLE');
        $fieldBlocks = array();
        $fieldLines = array();
        try {
            $listed = (new SalesDocumentFieldService())->listDefinitions($context, $entity, true);
            foreach (($listed['items'] ?? array()) as $field) {
                if (!empty($field['internal_only'])) {
                    continue;
                }
                $hidden = $template['config']['hidden_field_keys'] ?? array();
                $key = (string) ($field['field_key'] ?? '');
                if ($key !== '' && in_array($key, $hidden, true)) {
                    continue;
                }
                $type = (string) ($field['data_type'] ?? 'text');
                $sample = (string) ($field['default_value'] ?? '');
                if ($sample === '') {
                    if ($type === 'photo') {
                        $sample = (string) ($template['logo_url'] ?? '');
                    } elseif ($type === 'pdf') {
                        $sample = (string) ($template['pdf_url'] ?? '');
                    } elseif ($type === 'date') {
                        $sample = date('Y-m-d');
                    } elseif (in_array($type, array('number', 'currency', 'percentage'), true)) {
                        $sample = '10';
                    } else {
                        $sample = 'Sample ' . (string) ($field['label'] ?? 'field');
                    }
                }
                $fieldBlocks[] = array(
                    'label' => (string) ($field['label'] ?? ''),
                    'value' => $sample,
                    'type' => $type,
                );
                $fieldLines[] = (string) ($field['label'] ?? '') . ': ' . $sample;
            }
        } catch (\Throwable $e) {
        }
        $doc = array(
            'title' => 'Acme Industries Pvt Ltd',
            'customer' => 'Acme Industries Pvt Ltd',
            'quote_no' => $number,
            'valid_until' => date('Y-m-d', strtotime('+15 days')),
            'payment_terms' => '30 days from invoice',
            'delivery_terms' => 'Ex-works, 2 weeks',
            'subtotal' => 118000,
            'discount_amount' => 3000,
            'tax_amount' => 10000,
            'total_amount' => 125000,
            'document_description' => 'Supply and implementation of Karat Infinity ERP, including installation, training and first-year support.',
            'company_id' => $this->model->companyId($context),
            'brand_id' => $this->model->brandId($context),
            '_theme' => $theme,
            '_template' => $template,
            '_field_blocks' => $fieldBlocks,
        );
        $items = array(
            array('product_name' => 'Industrial mixer MX-200', 'quantity' => '2', 'line_total' => 80000),
            array('product_name' => 'Spare kit SK-12', 'quantity' => '1', 'line_total' => 38000),
        );
        $html = (new SalesDocumentService())->previewHtml($entity, $kind, $number, $doc, $items, $fieldLines);
        return array(
            'html' => $html,
            'entity' => $entity,
            'template' => $template,
            'theme' => $theme,
        );
    }

    public function bundleForRow(string $entity, array $row): array
    {
        $entity = $this->entity($entity) ?: 'quote';
        $context = array(
            'company_id' => (int) ($row['company_id'] ?? 1),
            'brand_id' => (int) ($row['brand_id'] ?? 1),
            'is_admin' => true,
        );
        $this->seedDefaults($context);
        $theme = $this->fallbackTheme();
        $template = $this->fallbackTemplate($entity);
        $rowTemplateId = (int) ($row['template_id'] ?? 0);
        $rowThemeId = (int) ($row['theme_id'] ?? 0);
        if ($this->model->tableExists('sales_document_templates')) {
            $b = $this->model->db()->table('sales_document_templates');
            $this->model->applyTenant($b, $context);
            if ($rowTemplateId > 0) {
                $found = $b->where('id', $rowTemplateId)->get()->getRowArray();
            } else {
                $found = $b->where('entity_type', $entity)->orderBy('is_default', 'DESC')->orderBy('id', 'ASC')->get()->getRowArray();
            }
            if ($found) {
                $template = $found;
            }
        }
        $themeId = $rowThemeId > 0 ? $rowThemeId : (int) ($template['theme_id'] ?? 0);
        if ($this->model->tableExists('sales_document_themes')) {
            $tb = $this->model->db()->table('sales_document_themes');
            $this->model->applyTenant($tb, $context);
            if ($themeId > 0) {
                $tb->where('id', $themeId);
            } else {
                $tb->orderBy('is_default', 'DESC')->orderBy('id', 'ASC');
            }
            $foundTheme = $tb->get()->getRowArray();
            if ($foundTheme) {
                $theme = $foundTheme;
            }
        }
        return array(
            'theme' => $this->themeDto($theme),
            'template' => $this->templateDto($template),
        );
    }

    protected function seedDefaults(array $context): void
    {
        if (!$this->model->tableExists('sales_document_themes') || !$this->model->tableExists('sales_document_templates')) {
            return;
        }
        $company = max(1, $this->model->companyId($context));
        $brand = max(1, $this->model->brandId($context));
        foreach ($this->themeCatalog() as $i => $pack) {
            $exists = $this->model->db()->table('sales_document_themes')
                ->where('company_id', $company)->where('brand_id', $brand)->where('name', $pack['name'])->get()->getRowArray();
            if ($exists) {
                continue;
            }
            $this->model->db()->table('sales_document_themes')->insert(array(
                'company_id' => $company,
                'brand_id' => $brand,
                'name' => $pack['name'],
                'is_default' => $i === 0 ? 1 : 0,
                'primary_color' => $pack['primary_color'],
                'accent_color' => $pack['accent_color'],
                'banner_color' => $pack['banner_color'],
                'text_color' => $pack['text_color'],
                'background_color' => $pack['background_color'],
                'font_family' => $pack['font_family'],
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
        $theme = $this->model->db()->table('sales_document_themes')->where('company_id', $company)->where('brand_id', $brand)->orderBy('is_default', 'DESC')->get()->getRowArray();
        $themeId = $theme ? (int) $theme['id'] : null;
        $hasLayout = $this->model->db()->fieldExists('layout_key', 'sales_document_templates');
        foreach (array('quote', 'proforma', 'invoice') as $entity) {
            $existing = $this->model->db()->table('sales_document_templates')
                ->where('company_id', $company)->where('brand_id', $brand)->where('entity_type', $entity)->get()->getResultArray();
            $have = array();
            foreach ($existing as $row) {
                $key = strtolower((string) ($row['layout_key'] ?? ''));
                if ($key !== '') {
                    $have[$key] = true;
                }
            }
            if ($hasLayout && $existing && empty($have)) {
                $first = $existing[0];
                $rename = array(
                    'layout_key' => 'classic',
                    'updated_at' => date('Y-m-d H:i:s'),
                );
                if (stripos((string) ($first['name'] ?? ''), 'Standard') === 0) {
                    $rename['name'] = 'Classic';
                }
                $this->model->db()->table('sales_document_templates')->where('id', (int) $first['id'])->update($rename);
                $have['classic'] = true;
            }
            $firstStyle = true;
            foreach ($this->styleCatalog() as $key => $style) {
                if (!empty($have[$key])) {
                    $firstStyle = false;
                    continue;
                }
                $row = array(
                    'company_id' => $company,
                    'brand_id' => $brand,
                    'entity_type' => $entity,
                    'name' => $style['name'],
                    'theme_id' => $themeId,
                    'is_default' => ($existing || !$firstStyle) ? 0 : 1,
                    'show_banner' => $style['show_banner'],
                    'show_buyer' => 1,
                    'show_items' => 1,
                    'show_totals' => 1,
                    'show_terms' => $style['show_terms'],
                    'show_custom_fields' => 1,
                    'show_footer' => 1,
                    'footer_text' => $style['footer_text'],
                    'created_at' => date('Y-m-d H:i:s'),
                );
                if ($hasLayout) {
                    $row['layout_key'] = $key;
                }
                $this->model->db()->table('sales_document_templates')->insert($row);
                $firstStyle = false;
                $have[$key] = true;
            }
        }
    }

    protected function styleCatalog(): array
    {
        return array(
            'classic' => array('name' => 'Classic', 'show_banner' => 1, 'show_terms' => 1, 'footer_text' => 'Thank you for your business.'),
            'modern' => array('name' => 'Modern', 'show_banner' => 1, 'show_terms' => 1, 'footer_text' => 'Questions? Reply to this quotation.'),
            'minimal' => array('name' => 'Minimal', 'show_banner' => 0, 'show_terms' => 1, 'footer_text' => 'Thank you.'),
            'compact' => array('name' => 'Compact', 'show_banner' => 0, 'show_terms' => 0, 'footer_text' => ''),
            'premium' => array('name' => 'Premium', 'show_banner' => 1, 'show_terms' => 1, 'footer_text' => 'We value your partnership.'),
            'branded' => array('name' => 'Banner / Branded', 'show_banner' => 1, 'show_terms' => 1, 'footer_text' => 'This quotation uses your company colours and logo.'),
        );
    }

    protected function themeCatalog(): array
    {
        return array(
            array('name' => 'Midnight', 'primary_color' => '#1f2a44', 'accent_color' => '#1d4ed8', 'banner_color' => '#1f2a44', 'text_color' => '#0f172a', 'background_color' => '#ffffff', 'font_family' => 'Georgia, serif'),
            array('name' => 'Ocean', 'primary_color' => '#0e4d6b', 'accent_color' => '#0284c7', 'banner_color' => '#0369a1', 'text_color' => '#0c4a6e', 'background_color' => '#f8fbff', 'font_family' => 'Arial, Helvetica, sans-serif'),
            array('name' => 'Forest', 'primary_color' => '#14532d', 'accent_color' => '#15803d', 'banner_color' => '#166534', 'text_color' => '#14532d', 'background_color' => '#f7fbf6', 'font_family' => 'Arial, Helvetica, sans-serif'),
            array('name' => 'Ember', 'primary_color' => '#7f1d1d', 'accent_color' => '#ea580c', 'banner_color' => '#9a3412', 'text_color' => '#431407', 'background_color' => '#fff7ed', 'font_family' => 'Trebuchet MS, sans-serif'),
            array('name' => 'Sand', 'primary_color' => '#78716c', 'accent_color' => '#d97706', 'banner_color' => '#a8a29e', 'text_color' => '#1c1917', 'background_color' => '#faf6f1', 'font_family' => 'Georgia, serif'),
        );
    }

    protected function fallbackTheme(): array
    {
        return array(
            'id' => 0,
            'name' => 'Standard',
            'is_default' => 1,
            'primary_color' => '#1f2a44',
            'accent_color' => '#1d4ed8',
            'banner_color' => '#1f2a44',
            'text_color' => '#0f172a',
            'background_color' => '#ffffff',
            'font_family' => 'Arial, Helvetica, sans-serif',
        );
    }

    protected function fallbackTemplate($entity): array
    {
        return array(
            'id' => 0,
            'entity_type' => $entity ?: 'quote',
            'name' => 'Standard',
            'theme_id' => 0,
            'is_default' => 1,
            'show_banner' => 1,
            'show_buyer' => 1,
            'show_items' => 1,
            'show_totals' => 1,
            'show_terms' => 1,
            'show_custom_fields' => 1,
            'show_footer' => 1,
            'footer_text' => 'Thank you for your business.',
            'layout_key' => 'classic',
            'logo_url' => '',
            'pdf_url' => '',
            'sales_type' => '',
            'config' => $this->defaultConfig(),
        );
    }

    protected function themeDto(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'name' => (string) ($row['name'] ?? 'Standard'),
            'is_default' => !empty($row['is_default']),
            'primary_color' => (string) ($row['primary_color'] ?? '#1f2a44'),
            'accent_color' => (string) ($row['accent_color'] ?? '#1d4ed8'),
            'banner_color' => (string) ($row['banner_color'] ?? '#1f2a44'),
            'text_color' => (string) ($row['text_color'] ?? '#0f172a'),
            'background_color' => (string) ($row['background_color'] ?? '#ffffff'),
            'font_family' => (string) ($row['font_family'] ?? 'Arial, Helvetica, sans-serif'),
        );
    }

    protected function templateDto(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'entity_type' => (string) ($row['entity_type'] ?? 'quote'),
            'name' => (string) ($row['name'] ?? 'Standard'),
            'theme_id' => (int) ($row['theme_id'] ?? 0),
            'is_default' => !empty($row['is_default']),
            'show_banner' => !empty($row['show_banner']),
            'show_buyer' => !empty($row['show_buyer']),
            'show_items' => !empty($row['show_items']),
            'show_totals' => !empty($row['show_totals']),
            'show_terms' => !empty($row['show_terms']),
            'show_custom_fields' => !empty($row['show_custom_fields']),
            'show_footer' => !empty($row['show_footer']),
            'footer_text' => (string) ($row['footer_text'] ?? ''),
            'layout_key' => $this->layoutKey($row['layout_key'] ?? 'classic'),
            'logo_path' => (string) ($row['logo_path'] ?? ''),
            'pdf_path' => (string) ($row['pdf_path'] ?? ''),
            'logo_url' => $this->publicUrl((string) ($row['logo_path'] ?? '')),
            'pdf_url' => $this->publicUrl((string) ($row['pdf_path'] ?? '')),
            'sales_type' => (string) ($row['sales_type'] ?? ''),
            'config' => $this->decodeConfig($row['config_json'] ?? null),
        );
    }

    public function defaultConfig(): array
    {
        return array(
            'sections' => array(
                array('key' => 'header', 'on' => 1, 'title' => ''),
                array('key' => 'description', 'on' => 1, 'title' => 'Description'),
                array('key' => 'custom_fields', 'on' => 1, 'title' => 'Additional information'),
                array('key' => 'items', 'on' => 1, 'title' => 'Items'),
                array('key' => 'totals', 'on' => 1, 'title' => ''),
                array('key' => 'terms', 'on' => 1, 'title' => 'Terms'),
                array('key' => 'footer', 'on' => 1, 'title' => ''),
            ),
            'columns' => array(
                array('key' => 'name', 'on' => 1, 'label' => 'Item'),
                array('key' => 'sku', 'on' => 0, 'label' => 'SKU'),
                array('key' => 'qty', 'on' => 1, 'label' => 'Qty'),
                array('key' => 'unit', 'on' => 0, 'label' => 'Unit'),
                array('key' => 'rate', 'on' => 0, 'label' => 'Unit Price'),
                array('key' => 'discount', 'on' => 0, 'label' => 'Discount'),
                array('key' => 'tax', 'on' => 0, 'label' => 'Tax'),
                array('key' => 'amount', 'on' => 1, 'label' => 'Amount'),
                array('key' => 'delivery', 'on' => 0, 'label' => 'Delivery days'),
            ),
            'hidden_field_keys' => array(),
            'description_title' => 'Description',
            'template_kind' => 'standard',
        );
    }

    protected function decodeConfig($raw): array
    {
        $base = $this->defaultConfig();
        if (is_array($raw)) {
            $parsed = $raw;
        } else {
            $parsed = json_decode((string) $raw, true);
        }
        if (!is_array($parsed)) {
            return $base;
        }
        return array_merge($base, $parsed);
    }

    protected function layoutKey($value): string
    {
        $value = strtolower(trim((string) $value));
        if (!in_array($value, array('classic', 'modern', 'minimal', 'compact', 'premium', 'branded'), true)) {
            return 'classic';
        }
        return $value;
    }

    protected function publicUrl($path): string
    {
        $path = ltrim(str_replace('\\', '/', (string) $path), '/');
        if ($path === '') {
            return '';
        }
        if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
            return $path;
        }
        return rtrim(base_url($path), '/');
    }

    protected function entity($value): string
    {
        $value = strtolower(trim((string) $value));
        if ($value === 'quotation') {
            $value = 'quote';
        }
        if ($value === 'proforma_invoice') {
            $value = 'proforma';
        }
        if (!in_array($value, array('quote', 'proforma', 'invoice', ''), true)) {
            return '';
        }
        return $value;
    }

    protected function color($value): string
    {
        $value = trim((string) $value);
        if (preg_match('/^#[0-9A-Fa-f]{3,8}$/', $value)) {
            return $value;
        }
        return '#1f2a44';
    }

    protected function on(array $payload, $key, $default): int
    {
        if (!array_key_exists($key, $payload)) {
            return (int) $default;
        }
        return !empty($payload[$key]) ? 1 : 0;
    }

    protected function clip($value, $max): string
    {
        $value = trim((string) $value);
        if (strlen($value) > $max) {
            return substr($value, 0, $max);
        }
        return $value;
    }

    protected function clearDefaultTheme(array $context): void
    {
        $b = $this->model->db()->table('sales_document_themes');
        $this->model->applyTenant($b, $context);
        $b->update(array('is_default' => 0));
    }

    protected function clearDefaultTemplate(array $context, $entity): void
    {
        $b = $this->model->db()->table('sales_document_templates');
        $this->model->applyTenant($b, $context);
        $b->where('entity_type', $entity)->update(array('is_default' => 0));
    }

    protected function assertView(array $context): void
    {
        if ($this->access->can($context, 'quotations.view') || $this->access->can($context, 'invoices.view') || $this->access->can($context, 'orders.view') || $this->access->can($context, 'settings.manage') || $this->access->can($context, 'sales.*') || !empty($context['is_admin'])) {
            return;
        }
        $this->access->assertCan($context, 'quotations.view');
    }

    protected function assertManage(array $context): void
    {
        if ($this->access->can($context, 'settings.manage') || $this->access->can($context, 'quotations.edit') || $this->access->can($context, 'sales.*') || !empty($context['is_admin'])) {
            return;
        }
        $this->access->assertCan($context, 'quotations.edit');
    }
}
