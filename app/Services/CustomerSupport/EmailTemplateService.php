<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\EmailTemplateModel;

/**
 * Template library, sanitizer, branding merge, and acknowledgement render.
 * PHP 7.4 compatible. Does not send mail by itself.
 */
class EmailTemplateService
{
    /** @var EmailTemplateModel */
    protected $model;

    public function __construct()
    {
        $this->model = new EmailTemplateModel();
    }

    public function isReady()
    {
        return $this->model->ready();
    }

    /**
     * @param int $templateId
     * @return array
     */
    public function assetsForTemplate($templateId)
    {
        return $this->model->assetsForTemplate((int) $templateId);
    }

    /**
     * @param mixed $actorId
     * @return array
     */
    public function listDraftAssets($actorId)
    {
        return $this->model->listDraftAssets($actorId);
    }

    public function listTemplates(array $filters)
    {
        return $this->model->listTemplates($filters);
    }

    public function find($id)
    {
        return $this->model->findForBrand($id);
    }

    public function save(array $input, $actorId)
    {
        if (!$this->isReady()) {
            throw new \RuntimeException('Email template tables are not installed. Apply build 34.');
        }

        $event = EmailTemplateCatalog::find(isset($input['event_key']) ? (string) $input['event_key'] : '');
        if (!$event) {
            throw new \RuntimeException('Choose a supported email event.');
        }

        $name = trim(isset($input['name']) ? (string) $input['name'] : '');
        $subject = trim(isset($input['subject']) ? (string) $input['subject'] : '');
        if ($name === '' || $subject === '') {
            throw new \RuntimeException('Template name and subject are required.');
        }
        if (function_exists('mb_substr')) {
            $name = mb_substr($name, 0, 160);
            $subject = mb_substr($subject, 0, 255);
        } else {
            $name = substr($name, 0, 160);
            $subject = substr($subject, 0, 255);
        }

        $status = (isset($input['status']) && $input['status'] === 'published') ? 'published' : 'draft';
        $body = $this->sanitizeHtml(isset($input['body_html']) ? (string) $input['body_html'] : '');
        $payload = array(
            'name' => $name,
            'event_key' => $event['key'],
            'category' => $event['category'],
            'subject' => $this->sanitizeSubject($subject),
            'body_html' => $body,
            'status' => $status,
            'use_company_branding' => empty($input['use_company_branding']) ? 0 : 1,
            'logo_mode' => (isset($input['logo_mode']) && $input['logo_mode'] === 'custom') ? 'custom' : 'brand',
            'logo_asset_id' => !empty($input['logo_asset_id']) ? (int) $input['logo_asset_id'] : null,
            'display_name_mode' => 'custom',
            'custom_display_name' => $this->clip(isset($input['custom_display_name']) ? $input['custom_display_name'] : '', 160),
            'header_title' => $this->clip(isset($input['header_title']) ? $input['header_title'] : '', 160),
            'accent_color' => $this->color(isset($input['accent_color']) ? $input['accent_color'] : ''),
            'button_color' => $this->color(isset($input['button_color']) ? $input['button_color'] : ''),
            'footer_text' => $this->clip(isset($input['footer_text']) ? $input['footer_text'] : '', 2000),
            'updated_by_id' => $actorId !== null ? (int) $actorId : null
        );
        if (!empty($input['show_header']) && trim($payload['custom_display_name']) === '') {
            throw new \RuntimeException('Enter a company name.');
        }
        if (!empty($payload['logo_asset_id'])) {
            $logo = $this->model->findAsset($payload['logo_asset_id']);
            if (!$logo || $logo['kind'] === 'pdf') {
                throw new \RuntimeException('The selected logo is not available for this brand.');
            }
        }

        $id = isset($input['id']) ? (int) $input['id'] : 0;
        $existing = null;
        if ($id > 0) {
            $existing = $this->model->findForBrand($id);
            if (!$existing) {
                throw new \RuntimeException('Template was not found for this brand.');
            }
        }
        if ($this->model->hasColumn('cs_email_templates', 'layout_json')) {
            $layout = array();
            if ($existing && !empty($existing['layout_json'])) {
                $decoded = json_decode((string) $existing['layout_json'], true);
                if (is_array($decoded)) {
                    $layout = $decoded;
                }
            }
            $layout['show_header'] = empty($input['show_header']) ? 0 : 1;
            $layout['show_footer'] = empty($input['show_footer']) ? 0 : 1;
            $layout['logo_width'] = $this->boundInt(isset($input['logo_width']) ? $input['logo_width'] : 28, 28, 20, 600);
            $layout['logo_height'] = $this->boundInt(isset($input['logo_height']) ? $input['logo_height'] : 28, 28, 20, 300);
            $layout['outer_background_color'] = $this->color(isset($input['outer_background_color']) ? $input['outer_background_color'] : '') ?: '#f4f6fb';
            $layout['email_background_color'] = $this->color(isset($input['email_background_color']) ? $input['email_background_color'] : '') ?: '#ffffff';
            $layout['header_image_asset_id'] = $this->ownedImageId(isset($input['header_image_asset_id']) ? $input['header_image_asset_id'] : 0);
            $layout['footer_image_asset_id'] = $this->ownedImageId(isset($input['footer_image_asset_id']) ? $input['footer_image_asset_id'] : 0);
            if (isset($input['content_blocks'])) {
                $postedBlocks = json_decode((string) $input['content_blocks'], true);
                $normalizedBlocks = $this->normalizeContentBlocks(is_array($postedBlocks) ? $postedBlocks : array());
                $layout['content_blocks'] = $normalizedBlocks['blocks'];
                $layout['new_card_defaults'] = $normalizedBlocks['defaults'];
            }
            $payload['layout_json'] = json_encode($layout);
        }
        if ($id > 0) {
            if ($existing['event_key'] !== $event['key'] && !empty($existing['is_default'])) {
                $payload['is_default'] = null;
            }
            if ($status !== 'published') {
                $payload['is_default'] = null;
            }
            $this->model->updateTemplate($id, $payload);
            $this->attachPostedAssets($id, $input);
            return $id;
        }

        $payload['created_by_id'] = $payload['updated_by_id'];
        $payload['is_default'] = null;
        $id = $this->model->insertTemplate($payload);
        $this->attachPostedAssets($id, $input);
        return $id;
    }

    protected function attachPostedAssets($templateId, array $input)
    {
        $ids = array();
        if (!empty($input['asset_ids'])) {
            $ids = preg_split('/[^0-9]+/', (string) $input['asset_ids']);
        }
        $this->model->claimAssets((int) $templateId, $ids);
        if ($this->model->hasColumn('cs_email_template_assets', 'include_in_email')) {
            $included = array();
            if (!empty($input['pdf_include']) && is_array($input['pdf_include'])) {
                $included = array_map('intval', $input['pdf_include']);
            }
            $this->model->setPdfInclusion((int) $templateId, $included);
        }
    }

    public function duplicate($id, $actorId)
    {
        $row = $this->model->findForBrand($id);
        if (!$row) {
            throw new \RuntimeException('Template was not found for this brand.');
        }
        unset($row['id'], $row['created_at'], $row['updated_at'], $row['deleted_at']);
        $row['name'] = $this->clip('Copy of ' . $row['name'], 160);
        $row['status'] = 'draft';
        $row['is_default'] = null;
        $row['created_by_id'] = $actorId !== null ? (int) $actorId : null;
        $row['updated_by_id'] = $row['created_by_id'];
        return $this->model->insertTemplate($row);
    }

    public function setDefault($id)
    {
        $row = $this->model->findForBrand($id);
        if (!$row) {
            throw new \RuntimeException('Template was not found for this brand.');
        }
        if (!$this->model->setDefault($id, $row['event_key'])) {
            throw new \RuntimeException('The default template could not be saved.');
        }
    }

    public function setStatus($id, $status)
    {
        $row = $this->model->findForBrand($id);
        if (!$row) {
            throw new \RuntimeException('Template was not found for this brand.');
        }
        $status = $status === 'published' ? 'published' : 'draft';
        $data = array('status' => $status);
        if ($status === 'draft') {
            $data['is_default'] = null;
        }
        $this->model->updateTemplate($id, $data);
    }

    public function delete($id)
    {
        $row = $this->model->findForBrand($id);
        if (!$row) {
            throw new \RuntimeException('Template was not found for this brand.');
        }
        $this->model->softDelete($id);
        return !empty($row['is_default']);
    }

    public function storeUpload($templateId, $kind, array $file, $actorId)
    {
        if (!$this->isReady()) {
            throw new \RuntimeException('Email template tables are not installed.');
        }
        if ($templateId > 0 && !$this->model->findForBrand($templateId)) {
            throw new \RuntimeException('Template was not found for this brand.');
        }
        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            throw new \RuntimeException('Upload did not arrive.');
        }

        $kind = $kind === 'pdf' ? 'pdf' : ($kind === 'logo' ? 'logo' : 'image');
        $max = $kind === 'pdf' ? 5 * 1024 * 1024 : 2 * 1024 * 1024;
        $size = isset($file['size']) ? (int) $file['size'] : 0;
        if ($size <= 0 || $size > $max) {
            if ($kind === 'pdf') {
                throw new \RuntimeException('PDF must be 5 MB or smaller.');
            }
            throw new \RuntimeException($kind === 'logo' ? 'Logo file must be 2 MB or smaller.' : 'Image must be 2 MB or smaller.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file['tmp_name']);
        $raster = array('image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp');
        $vector = '';
        if ($kind === 'pdf') {
            if ($mime !== 'application/pdf') {
                throw new \RuntimeException('This file type is not allowed.');
            }
        } elseif (isset($raster[$mime])) {
            $vector = '';
        } elseif ($kind === 'logo') {
            $vector = $this->detectVectorLogo($file['tmp_name'], isset($file['name']) ? (string) $file['name'] : '');
            if ($vector === '') {
                throw new \RuntimeException('Logo files must be PNG, JPG, WEBP, SVG, or AI.');
            }
        } else {
            throw new \RuntimeException($kind === 'logo'
                ? 'Logo files must be PNG, JPG, WEBP, SVG, or AI.'
                : 'This file type is not allowed.');
        }

        $brandId = (int) BrandContext::current()->getBrandId();
        $dir = WRITEPATH . 'customer_support/email_templates/' . $brandId;
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('Template media storage is not available.');
        }

        $token = bin2hex(random_bytes(16));
        $width = null;
        $height = null;
        if ($vector !== '') {
            $sourceExt = $vector === 'svg' ? 'svg' : 'ai';
            $sourcePath = $dir . DIRECTORY_SEPARATOR . $token . '.' . $sourceExt;
            $pngPath = $dir . DIRECTORY_SEPARATOR . $token . '.png';
            if (!@copy($file['tmp_name'], $sourcePath)) {
                throw new \RuntimeException('The file could not be stored.');
            }
            try {
                $this->convertLogoToPng($sourcePath, $pngPath, $vector);
            } catch (\Throwable $e) {
                @unlink($sourcePath);
                @unlink($pngPath);
                throw $e;
            }
            $info = @getimagesize($pngPath);
            if (!is_array($info) || (int) $info[0] < 1 || (int) $info[1] < 1) {
                @unlink($sourcePath);
                @unlink($pngPath);
                throw new \RuntimeException('The logo could not be converted to PNG. The file was not saved.');
            }
            $stored = $token . '.png';
            $mime = 'image/png';
            $size = (int) filesize($pngPath);
            $width = (int) $info[0];
            $height = (int) $info[1];
        } else {
            $ext = $kind === 'pdf' ? 'pdf' : $raster[$mime];
            $stored = $token . '.' . $ext;
            $dest = $dir . DIRECTORY_SEPARATOR . $stored;
            if (!move_uploaded_file($file['tmp_name'], $dest)) {
                throw new \RuntimeException('The file could not be stored.');
            }
            if ($kind !== 'pdf') {
                $info = @getimagesize($dest);
                if (is_array($info)) {
                    $width = (int) $info[0];
                    $height = (int) $info[1];
                }
            }
        }

        $original = isset($file['name']) ? basename(str_replace(array('\\', '/'), '', (string) $file['name'])) : $stored;
        $original = $this->clip($original, 255);
        $storedPath = $dir . DIRECTORY_SEPARATOR . $stored;
        if ($kind !== 'pdf' && is_file($storedPath)) {
            $hash = @hash_file('sha256', $storedPath);
            $matchId = is_string($hash) ? $this->matchingImageId($hash, (int) $size, $stored) : 0;
            if ($matchId > 0) {
                @unlink($storedPath);
                if ($vector !== '') {
                    @unlink($dir . DIRECTORY_SEPARATOR . $token . '.' . ($vector === 'svg' ? 'svg' : 'ai'));
                }
                return $matchId;
            }
        }

        $assetId = $this->model->insertAsset(array(
            'template_id' => $templateId > 0 ? (int) $templateId : null,
            'kind' => $kind,
            'original_name' => $original !== '' ? $original : $stored,
            'stored_name' => $stored,
            'mime_type' => $mime,
            'byte_size' => $size,
            'width' => $width,
            'height' => $height,
            'created_by_id' => $actorId !== null ? (int) $actorId : null
        ));
        if ($assetId <= 0) {
            @unlink($dir . DIRECTORY_SEPARATOR . $stored);
            if ($vector !== '') {
                @unlink($dir . DIRECTORY_SEPARATOR . $token . '.' . ($vector === 'svg' ? 'svg' : 'ai'));
            }
            throw new \RuntimeException('The file could not be stored.');
        }
        return $assetId;
    }

    public function authorizedFile($assetId)
    {
        $asset = $this->model->findAsset($assetId);
        if (!$asset) {
            return null;
        }
        $path = $this->assetPath($asset);
        if ($path === '' || !is_file($path)) {
            return null;
        }
        $asset['absolute_path'] = $path;
        return $asset;
    }

    public function libraryImages()
    {
        $rows = array();
        $groups = array();
        foreach ($this->model->imageAssetsForBrand() as $row) {
            $path = $this->assetPath($row);
            $missing = ($path === '' || !is_file($path));
            $hash = '';
            if (!$missing) {
                $hash = (string) @hash_file('sha256', $path);
                if ($hash !== '') {
                    if (!isset($groups[$hash])) {
                        $groups[$hash] = 0;
                    }
                    $groups[$hash]++;
                }
            }
            $rows[] = array(
                'id' => (int) $row['id'],
                'name' => (string) $row['original_name'],
                'kind' => (string) $row['kind'],
                'size' => (int) $row['byte_size'],
                'width' => isset($row['width']) ? (int) $row['width'] : 0,
                'height' => isset($row['height']) ? (int) $row['height'] : 0,
                'missing' => $missing ? 1 : 0,
                'hash' => $hash,
                'url' => site_url('customer-support/email/templates/assets/' . (int) $row['id'])
            );
        }
        foreach ($rows as $index => $row) {
            $rows[$index]['copies'] = ($row['hash'] !== '' && isset($groups[$row['hash']])) ? (int) $groups[$row['hash']] : 1;
        }
        return $rows;
    }

    public function removeAsset($assetId)
    {
        $asset = $this->model->findAsset($assetId);
        if (!$asset) {
            throw new \RuntimeException('File was not found for this brand.');
        }
        $reasons = $this->assetUsageReasons((int) $assetId);
        if (!empty($reasons)) {
            throw new \RuntimeException('This image is still used. ' . implode(' ', $reasons));
        }
        $path = $this->assetPath($asset);
        $this->model->softDeleteAsset($assetId);
        $asset['absolute_path'] = $path;
        if (is_file($asset['absolute_path'])) {
            @unlink($asset['absolute_path']);
        }
        $stem = preg_replace('/\.[A-Za-z0-9]+$/', '', $asset['absolute_path']);
        if (is_string($stem) && $stem !== '') {
            foreach (array('svg', 'ai', 'png') as $ext) {
                $extra = $stem . '.' . $ext;
                if ($extra !== $asset['absolute_path'] && is_file($extra)) {
                    @unlink($extra);
                }
            }
        }
    }

    public function sampleContext($audience)
    {
        $link = site_url('customer-support/portal/tickets/SAMPLE-TICKET');
        if ($audience === 'internal') {
            $link = site_url('customer-support/tickets/SAMPLE-TICKET');
        }
        $brand = $this->brandProfile(array());
        return array(
            'customer_name' => 'John Doe',
            'customer_email' => 'customer@example.com',
            'company_name' => 'Sample Customer Company',
            'customer_portal_link' => site_url('customer-support/portal'),
            'ticket_number' => 'TKT-2026-000123',
            'ticket_subject' => 'Sample support request',
            'ticket_status' => 'Open',
            'ticket_priority' => 'Medium',
            'ticket_details' => 'This is sample ticket detail for preview only.',
            'ticket_created_date' => date('d M Y'),
            'ticket_resolved_date' => '',
            'current_date' => date('d M Y'),
            'company_website' => $brand['website'],
            'ticket_link' => $link,
            'ticket_link_label' => 'Sample preview link',
            'assigned_agent' => 'Sample Agent',
            'support_team' => $brand['team_name'],
            'support_email' => $brand['support_email'],
            'brand_name' => $brand['name'],
            'brand_logo' => $brand['logo_url'],
            'brand_primary_color' => $brand['accent'],
            'sample' => true
        );
    }

    public function preview(array $template, array $context)
    {
        return $this->compose($template, $context, false);
    }

    public function renderPublishedDefault($eventKey, array $context)
    {
        if (!$this->isReady()) {
            return null;
        }
        $template = $this->model->publishedDefault($eventKey);
        if (!$template) {
            return null;
        }
        $event = EmailTemplateCatalog::find($eventKey);
        if (!$event || empty($event['connected'])) {
            return null;
        }
        return $this->compose($template, $context, true);
    }

    public function compose(array $template, array $context, $embedImages)
    {
        $event = EmailTemplateCatalog::find($template['event_key']);
        $audience = $event ? $event['audience'] : 'customer';
        $allowed = array();
        foreach (EmailTemplateCatalog::fieldsForAudience($audience) as $group) {
            foreach ($group as $key => $label) {
                $allowed[$key] = true;
            }
        }

        $brand = $this->brandProfile($template);
        $values = $context;
        if (!empty($template['use_company_branding'])) {
            if (empty($values['brand_logo'])) {
                $values['brand_logo'] = $brand['logo_url'];
            }
            if (empty($values['support_email'])) {
                $values['support_email'] = $brand['support_email'];
            }
            if (empty($values['support_team'])) {
                $values['support_team'] = $brand['team_name'];
            }
        }
        $displayMode = isset($template['display_name_mode']) ? (string) $template['display_name_mode'] : '';
        $customName = trim(isset($template['custom_display_name']) ? (string) $template['custom_display_name'] : '');
        if ($displayMode === 'custom') {
            $values['brand_name'] = $customName;
        } elseif ($customName !== '') {
            $values['brand_name'] = $customName;
        } elseif (empty($values['brand_name'])) {
            $values['brand_name'] = $brand['name'];
        }
        if (!empty($template['accent_color'])) {
            $values['brand_primary_color'] = (string) $template['accent_color'];
        } elseif (empty($values['brand_primary_color'])) {
            $values['brand_primary_color'] = $brand['accent'];
        }
        if (($template['logo_mode'] ?? '') === 'custom' && !empty($template['logo_asset_id'])) {
            $values['brand_logo'] = site_url('customer-support/email/templates/assets/' . (int) $template['logo_asset_id']);
        }

        $safe = array();
        foreach ($allowed as $key => $unused) {
            $safe[$key] = isset($values[$key]) ? (string) $values[$key] : '';
        }

        $body = $this->applyButtonColor($this->mergeHtml((string) $template['body_html'], $safe, $audience), isset($template['button_color']) ? $template['button_color'] : '');
        $accent = $this->color(isset($values['brand_primary_color']) ? $values['brand_primary_color'] : '') ?: '#ea580c';
        $button = $this->color(isset($template['button_color']) ? $template['button_color'] : '') ?: $accent;
        $header = trim((string) (isset($template['header_title']) ? $template['header_title'] : ''));
        if ($header === '') {
            $header = 'Customer Support';
        }
        $footer = trim((string) (isset($template['footer_text']) ? $template['footer_text'] : ''));
        $footer = $this->mergePlain($footer, $safe, true);
        $layout = array('show_header' => 1, 'show_footer' => 1);
        if (!empty($template['layout_json'])) {
            $decoded = json_decode((string) $template['layout_json'], true);
            if (is_array($decoded)) {
                $layout = array_merge($layout, $decoded);
            }
        }
        if (isset($template['show_header'])) {
            $layout['show_header'] = empty($template['show_header']) ? 0 : 1;
        }
        if (isset($template['show_footer'])) {
            $layout['show_footer'] = empty($template['show_footer']) ? 0 : 1;
        }
        if (isset($template['logo_width']) && $template['logo_width'] !== '') {
            $layout['logo_width'] = (int) $template['logo_width'];
        }
        if (isset($template['logo_height']) && $template['logo_height'] !== '') {
            $layout['logo_height'] = (int) $template['logo_height'];
        }
        if (isset($template['outer_background_color'])) {
            $outerColor = $this->color($template['outer_background_color']);
            if ($outerColor !== '') {
                $layout['outer_background_color'] = $outerColor;
            }
        }
        if (isset($template['email_background_color'])) {
            $emailColor = $this->color($template['email_background_color']);
            if ($emailColor !== '') {
                $layout['email_background_color'] = $emailColor;
            }
        }
        if (isset($template['header_image_asset_id'])) {
            $layout['header_image_asset_id'] = $this->ownedImageId($template['header_image_asset_id']);
        }
        if (isset($template['footer_image_asset_id'])) {
            $layout['footer_image_asset_id'] = $this->ownedImageId($template['footer_image_asset_id']);
        }
        if (isset($template['content_blocks']) && $template['content_blocks'] !== '') {
            $postedBlocks = json_decode((string) $template['content_blocks'], true);
            if (is_array($postedBlocks)) {
                $normalizedBlocks = $this->normalizeContentBlocks($postedBlocks);
                $layout['content_blocks'] = $normalizedBlocks['blocks'];
            }
        }
        $blockHtml = '';
        if (!empty($layout['content_blocks']) && is_array($layout['content_blocks'])) {
            $blockHtml = $this->renderContentBlocks($layout['content_blocks'], $embedImages, $safe, $audience);
        }
        if ($blockHtml !== '') {
            $body = $this->applyButtonColor($blockHtml, isset($template['button_color']) ? $template['button_color'] : '');
        }
        $logoHtml = '';
        if ($safe['brand_logo'] !== '') {
            $logoSrc = $safe['brand_logo'];
            if ($logoSrc !== '') {
                $logoHtml = $this->logoTag($logoSrc, $layout);
            }
        }
        $brandLabel = $safe['brand_name'];
        $headerRow = '';
        if (!empty($layout['show_header'])) {
            $headerRow = '<tr><td class="cs-pad" style="padding:18px 22px 12px">'
                . $this->hybridPair(
                    '<div style="font-size:16px;font-weight:750;line-height:1.4;color:#111827">' . $logoHtml . $this->escText($brandLabel) . '</div>',
                    66,
                    '<div style="font-size:13px;line-height:1.4;color:#64748b;text-align:right" class="cs-head-title">' . $this->escText($header) . '</div>',
                    34,
                    12
                )
                . '<div style="height:3px;background:' . $this->escAttr($accent) . ';margin-top:12px;line-height:3px;font-size:1px">&nbsp;</div></td></tr>';
        }
        $footerRow = '';
        if (!empty($layout['show_footer'])) {
            $footerRow = '<tr><td class="cs-pad" style="padding:8px 22px 20px;color:#64748b;font-size:13px;line-height:1.5">'
                . ($footer !== '' ? nl2br($this->escText($footer)) : '')
                . '</td></tr>';
        }
        $headerImage = $this->placedImageRow(isset($layout['header_image_asset_id']) ? $layout['header_image_asset_id'] : 0, false, '0 22px 12px');
        $footerImage = $this->placedImageRow(isset($layout['footer_image_asset_id']) ? $layout['footer_image_asset_id'] : 0, false, '8px 22px 0');

        $outerBg = $this->color(isset($layout['outer_background_color']) ? $layout['outer_background_color'] : '') ?: '#f4f6fb';
        $emailBg = $this->color(isset($layout['email_background_color']) ? $layout['email_background_color'] : '') ?: '#ffffff';
        $inner = '<!--[if mso]><table role="presentation" width="600" cellpadding="0" cellspacing="0" align="center"><tr><td><![endif]-->'
            . '<table role="presentation" class="cs-shell" width="100%" cellpadding="0" cellspacing="0" bgcolor="' . $this->escAttr($emailBg) . '" style="width:100%;max-width:600px;background:' . $this->escAttr($emailBg) . ';border:1px solid #e6eaf2;border-radius:8px">'
            . $headerRow
            . $headerImage
            . '<tr><td class="cs-pad cs-copy" style="padding:16px 22px;color:#1f2937;font-size:14px;line-height:1.55">' . $body . '</td></tr>'
            . $footerImage
            . $footerRow
            . '</table>'
            . '<!--[if mso]></td></tr></table><![endif]-->';
        $html = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="' . $this->escAttr($outerBg) . '" style="background:' . $this->escAttr($outerBg) . ';margin:0;padding:0;width:100%;font-family:Arial,sans-serif">'
            . '<tr><td align="center" bgcolor="' . $this->escAttr($outerBg) . '" style="background:' . $this->escAttr($outerBg) . ';padding:16px 8px">'
            . $inner
            . '</td></tr></table>';

        $pdfs = array();
        $assetRows = array();
        if (!empty($template['id'])) {
            $assetRows = $this->model->assetsForTemplate((int) $template['id']);
        }
        if (!empty($template['preview_asset_ids']) && is_array($template['preview_asset_ids'])) {
            $seen = array();
            foreach ($assetRows as $row) {
                $seen[(int) $row['id']] = true;
            }
            foreach ($this->model->assetsByIds($template['preview_asset_ids']) as $row) {
                if (empty($seen[(int) $row['id']])) {
                    $assetRows[] = $row;
                }
            }
        }
        $pdfAllow = null;
        if (isset($template['pdf_include']) && is_array($template['pdf_include'])) {
            $pdfAllow = array();
            foreach ($template['pdf_include'] as $pdfId) {
                $pdfAllow[(int) $pdfId] = true;
            }
        }
        foreach ($assetRows as $asset) {
            if ($asset['kind'] !== 'pdf') {
                continue;
            }
            if ($pdfAllow !== null) {
                if (empty($pdfAllow[(int) $asset['id']])) {
                    continue;
                }
            } elseif (isset($asset['include_in_email']) && (int) $asset['include_in_email'] === 0) {
                continue;
            }
            $pdfs[] = array(
                'id' => (int) $asset['id'],
                'name' => (string) $asset['original_name'],
                'size' => (int) $asset['byte_size']
            );
        }
        if ($embedImages && !empty($pdfs)) {
            $ids = array();
            foreach ($pdfs as $pdf) {
                $ids[] = (int) $pdf['id'];
            }
            $html .= '<!--cs-pdfs:' . implode(',', $ids) . '-->';
        }

        $html = $this->emailDocument($html, $outerBg);
        $subject = $this->mergePlain((string) $template['subject'], $safe);
        $text = trim(html_entity_decode(strip_tags(str_replace(array('<br>', '<br/>', '</p>'), "\n", $body)), ENT_QUOTES, 'UTF-8'));
        $delivery = $this->rewriteAssetImages($html);
        $htmlBytes = strlen($delivery['html']);
        $previewHtml = $embedImages ? $this->embedLocalImages($html) : $delivery['html'];

        return array(
            'subject' => $subject,
            'html' => $delivery['html'],
            'preview_html' => $previewHtml,
            'html_bytes' => $htmlBytes,
            'html_status' => $this->htmlSizeStatus($htmlBytes),
            'text' => $text,
            'pdfs' => $pdfs,
            'button_color' => $button,
            'sample' => !empty($context['sample'])
        );
    }

    public function brandProfile(array $template)
    {
        $name = 'Support';
        $logo = '';
        $website = '';
        $email = '';
        try {
            $factorBrandCode = BrandContext::current()->getFactorBrandCode();
            $info = $factorBrandCode !== ''
                ? (new BrandResolver())->getCompanyInfo($factorBrandCode)
                : null;
            if (is_array($info)) {
                if (!empty($info['name'])) {
                    $name = (string) $info['name'];
                }
                if (!empty($info['logo'])) {
                    $logo = (string) $info['logo'];
                }
                if (!empty($info['website_url'])) {
                    $website = (string) $info['website_url'];
                }
                if (!empty($info['contact_email'])) {
                    $email = (string) $info['contact_email'];
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support template brand lookup: ' . $e->getMessage());
        }
        if ($logo !== '' && !preg_match('#^https?://#i', $logo)) {
            $logo = '';
        }
        $accent = '#ea580c';
        if (!empty($template['accent_color'])) {
            $accent = (string) $template['accent_color'];
        }
        return array(
            'name' => $name,
            'logo_url' => $logo,
            'website' => $website,
            'support_email' => $email,
            'team_name' => $name . ' Support',
            'accent' => $accent
        );
    }

    protected function mergeHtml($html, array $values, $audience)
    {
        $html = $this->sanitizeHtml($html);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $wrapped = '<div id="cs-mail-root">' . $html . '</div>';
        $dom->loadHTML('<?xml encoding="utf-8"?>' . $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $xpath = new \DOMXPath($dom);
        foreach ($xpath->query('//*[@href or @src]') as $node) {
            if (!$node instanceof \DOMElement) {
                continue;
            }
            foreach (array('href', 'src') as $attr) {
                if (!$node->hasAttribute($attr)) {
                    continue;
                }
                $raw = trim($node->getAttribute($attr));
                if (!preg_match('/^\{\{([a-z0-9_]+)\}\}$/', $raw, $match)) {
                    continue;
                }
                $key = $match[1];
                if (!array_key_exists($key, $values)) {
                    $node->setAttribute($attr, '#');
                    continue;
                }
                if (in_array($key, array('ticket_link', 'brand_logo', 'customer_portal_link', 'company_website'), true)) {
                    $node->setAttribute($attr, $values[$key] !== '' ? $values[$key] : '#');
                } else {
                    $node->setAttribute($attr, '#');
                }
            }
        }

        $textNodes = array();
        foreach ($xpath->query('//text()') as $text) {
            $textNodes[] = $text;
        }
        foreach ($textNodes as $text) {
            $updated = preg_replace_callback('/\{\{([a-z0-9_]+)\}\}/', function ($match) use ($values) {
                $key = $match[1];
                if (!array_key_exists($key, $values) || $key === 'brand_logo') {
                    return '';
                }
                return htmlspecialchars($values[$key], ENT_QUOTES, 'UTF-8');
            }, $text->nodeValue);
            $text->nodeValue = html_entity_decode((string) $updated, ENT_QUOTES, 'UTF-8');
        }

        $root = $dom->getElementById('cs-mail-root');
        if (!$root) {
            return '';
        }
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }
        return $out;
    }

    protected function applyButtonColor($html, $color)
    {
        $color = $this->color($color);
        if ($color === '' || strpos($html, 'data-cs-button') === false) {
            return $html;
        }
        return preg_replace('/(data-cs-button="ticket"[^>]*style="[^"]*background:)[^;"]+/i', '$1' . $color, $html);
    }

    protected function mergePlain($text, array $values, $keepLines = false)
    {
        if (!$keepLines) {
            $text = str_replace(array("\r", "\n"), ' ', (string) $text);
        } else {
            $text = str_replace("\r\n", "\n", (string) $text);
        }
        $replaced = preg_replace_callback('/\{\{([a-z0-9_]+)\}\}/', function ($match) use ($values) {
            $key = $match[1];
            if (!array_key_exists($key, $values) || $key === 'brand_logo') {
                return '';
            }
            return str_replace(array("\r", "\n"), ' ', $values[$key]);
        }, $text);
        return trim((string) $replaced);
    }

    public function sanitizeHtml($html)
    {
        $html = (string) $html;
        if (trim($html) === '') {
            return '';
        }
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><div id="cs-mail-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $allowed = array(
            'div' => array('style', 'id'),
            'p' => array('style'),
            'br' => array(),
            'strong' => array(),
            'b' => array(),
            'em' => array(),
            'i' => array(),
            'u' => array(),
            'ul' => array('style'),
            'ol' => array('style'),
            'li' => array(),
            'h1' => array('style'),
            'h2' => array('style'),
            'h3' => array('style'),
            'span' => array('style'),
            'a' => array('href', 'style', 'target', 'data-cs-button'),
            'img' => array('src', 'alt', 'style', 'width', 'height'),
            'blockquote' => array('style'),
            'hr' => array(),
            'table' => array('role', 'width', 'cellpadding', 'cellspacing', 'style'),
            'tbody' => array(),
            'thead' => array(),
            'tr' => array(),
            'td' => array('style', 'align', 'width'),
            'th' => array('style', 'align')
        );

        $this->cleanNode($dom->documentElement, $allowed);
        $root = $dom->getElementById('cs-mail-root');
        if (!$root) {
            return '';
        }
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }
        return $out;
    }

    protected function cleanNode(\DOMNode $node, array $allowed)
    {
        if ($node->hasChildNodes()) {
            $children = array();
            foreach ($node->childNodes as $child) {
                $children[] = $child;
            }
            foreach ($children as $child) {
                $this->cleanNode($child, $allowed);
            }
        }
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return;
        }
        $name = strtolower($node->nodeName);
        if ($name === 'div' && $node->attributes && $node->getAttribute('id') === 'cs-mail-root') {
            return;
        }
        if (!isset($allowed[$name])) {
            $parent = $node->parentNode;
            if ($parent) {
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
            }
            return;
        }
        if (!$node->hasAttributes()) {
            return;
        }
        $remove = array();
        foreach ($node->attributes as $attr) {
            $attrName = strtolower($attr->nodeName);
            if (!in_array($attrName, $allowed[$name], true) || strpos($attrName, 'on') === 0) {
                $remove[] = $attr->nodeName;
                continue;
            }
            $value = trim($attr->nodeValue);
            if ($attrName === 'href' || $attrName === 'src') {
                if (!$this->safeUrl($value)) {
                    $remove[] = $attr->nodeName;
                }
            }
            if ($attrName === 'style' && preg_match('/expression|javascript:|behavior|url\s*\(/i', $value)) {
                $remove[] = $attr->nodeName;
            }
        }
        foreach ($remove as $attrName) {
            $node->removeAttribute($attrName);
        }
    }

    protected function safeUrl($value)
    {
        if (preg_match('/^\{\{[a-z0-9_]+\}\}$/', $value)) {
            return true;
        }
        if (preg_match('#^cid:csasset[0-9]+$#', $value)) {
            return true;
        }
        if (preg_match('#^data:image/(png|jpeg|jpg|webp);base64,[a-z0-9+/=\s]+$#i', $value)) {
            return true;
        }
        if (preg_match('#^https?://#i', $value)) {
            return stripos($value, 'javascript:') === false;
        }
        if (strpos($value, 'customer-support/email/templates/assets/') !== false && strpos($value, '..') === false) {
            return true;
        }
        return $value === '#' || $value === '';
    }

    public function inlineImagesForHtml($html)
    {
        $images = array();
        if (!preg_match_all('#cid:csasset([0-9]+)#', (string) $html, $matches)) {
            return $images;
        }
        foreach (array_unique($matches[1]) as $id) {
            $asset = $this->authorizedFile((int) $id);
            if (!$asset || strpos((string) $asset['mime_type'], 'image/') !== 0 || empty($asset['absolute_path'])) {
                continue;
            }
            $ext = pathinfo($asset['absolute_path'], PATHINFO_EXTENSION);
            if ($ext === '') {
                $ext = 'jpg';
            }
            $images[] = array(
                'id' => (int) $id,
                'path' => $asset['absolute_path'],
                'name' => 'image-' . (int) $id . '.' . $ext,
                'mime' => (string) $asset['mime_type']
            );
        }
        return $images;
    }

    protected function rewriteAssetImages($html)
    {
        $html = preg_replace_callback('#src=(["\'])([^"\']+)\\1#', function ($match) {
            if (!preg_match('#/email/templates/assets/([0-9]+)#', $match[2], $idMatch)) {
                return $match[0];
            }
            $asset = $this->authorizedFile((int) $idMatch[1]);
            if (!$asset || strpos((string) $asset['mime_type'], 'image/') !== 0) {
                return $match[0];
            }
            return 'src=' . $match[1] . 'cid:csasset' . (int) $idMatch[1] . $match[1];
        }, (string) $html);
        return array('html' => $html);
    }

    protected function htmlSizeStatus($bytes)
    {
        $bytes = (int) $bytes;
        if ($bytes > 102400) {
            return 'Gmail may clip this message.';
        }
        if ($bytes > 81920) {
            return 'Close to the Gmail size limit.';
        }
        return 'Within recommended Gmail budget';
    }

    protected function embedLocalImages($html)
    {
        return preg_replace_callback('#src=(["\'])([^"\']+)\\1#', function ($match) {
            $src = $this->embedOneUrl($match[2]);
            return 'src=' . $match[1] . $src . $match[1];
        }, $html);
    }

    protected function embedOneUrl($url)
    {
        if (!preg_match('#/email/templates/assets/([0-9]+)#', (string) $url, $match)) {
            return (string) $url;
        }
        $asset = $this->authorizedFile((int) $match[1]);
        if (!$asset || strpos((string) $asset['mime_type'], 'image/') !== 0) {
            return '';
        }
        if ((int) $asset['byte_size'] > 1500000) {
            return '';
        }
        $bytes = @file_get_contents($asset['absolute_path']);
        if ($bytes === false) {
            return '';
        }
        return 'data:' . $asset['mime_type'] . ';base64,' . base64_encode($bytes);
    }

    protected function assetPath(array $asset)
    {
        $name = basename((string) $asset['stored_name']);
        if ($name === '' || $name !== $asset['stored_name']) {
            return '';
        }
        return WRITEPATH . 'customer_support/email_templates/' . (int) $asset['support_brand_id'] . DIRECTORY_SEPARATOR . $name;
    }

    protected function sanitizeSubject($subject)
    {
        return trim(str_replace(array("\r", "\n"), ' ', strip_tags($subject)));
    }

    protected function matchingImageId($hash, $size, $exceptStored)
    {
        foreach ($this->model->imageAssetsForBrand() as $row) {
            if ((string) $row['stored_name'] === (string) $exceptStored) {
                continue;
            }
            if ((int) $row['byte_size'] !== (int) $size) {
                continue;
            }
            $path = $this->assetPath($row);
            if ($path === '' || !is_file($path)) {
                continue;
            }
            $existing = @hash_file('sha256', $path);
            if (is_string($existing) && hash_equals($hash, $existing)) {
                return (int) $row['id'];
            }
        }
        return 0;
    }

    protected function ownedImageId($value)
    {
        $id = (int) $value;
        if ($id < 1) {
            return 0;
        }
        $asset = $this->model->findAsset($id);
        if (!$asset || $asset['kind'] === 'pdf') {
            return 0;
        }
        return $id;
    }

    protected function emailDocument($html, $outerBg)
    {
        $css = '<style>'
            . 'body{margin:0;padding:0;width:100%;}'
            . 'img{border:0;height:auto;line-height:100%;outline:none;text-decoration:none;}'
            . '@media screen and (max-width:480px){'
            . '.cs-shell{width:100% !important;max-width:100% !important;}'
            . '.cs-stack{display:block !important;width:100% !important;max-width:100% !important;min-width:0 !important;}'
            . '.cs-stack-gap{padding-right:0 !important;padding-bottom:12px !important;}'
            . '.cs-pad{padding-left:16px !important;padding-right:16px !important;}'
            . '.cs-card-pad{padding:12px 14px !important;}'
            . '.cs-icon{display:block !important;width:auto !important;padding:0 0 6px !important;}'
            . '.cs-head-title{text-align:left !important;}'
            . '.cs-photo{width:100% !important;max-width:100% !important;height:auto !important;}'
            . '}'
            . '</style>';
        return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<meta http-equiv="Content-Type" content="text/html;charset=utf-8">'
            . $css
            . '</head><body style="margin:0;padding:0;width:100%;background:' . $this->escAttr($outerBg) . ';">'
            . $html
            . '</body></html>';
    }

    protected function hybridPair($firstHtml, $firstPct, $secondHtml, $secondPct, $gapPx)
    {
        $firstPct = (int) $firstPct;
        $secondPct = (int) $secondPct;
        if ($firstPct < 1 || $firstPct > 99) {
            $firstPct = 40;
        }
        if ($secondPct < 1 || $firstPct + $secondPct !== 100) {
            $secondPct = 100 - $firstPct;
        }
        $gap = (int) $gapPx;
        if ($gap < 0) {
            $gap = 0;
        }
        $pad = $gap > 0 ? 'padding:0 ' . $gap . 'px 0 0;' : '';
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;">'
            . '<tr>'
            . '<td class="cs-stack cs-stack-gap" width="' . $firstPct . '%" valign="top" style="width:' . $firstPct . '%;vertical-align:top;box-sizing:border-box;' . $pad . '">' . $firstHtml . '</td>'
            . '<td class="cs-stack" width="' . $secondPct . '%" valign="top" style="width:' . $secondPct . '%;vertical-align:top;box-sizing:border-box;">' . $secondHtml . '</td>'
            . '</tr></table>';
    }

    protected function placedImageRow($assetId, $embedImages, $padding)
    {
        $assetId = (int) $assetId;
        if ($assetId < 1 || !$this->authorizedFile($assetId)) {
            return '';
        }
        $url = site_url('customer-support/email/templates/assets/' . $assetId);
        if ($embedImages) {
            $embedded = $this->embedOneUrl($url);
            if ($embedded !== '') {
                $url = $embedded;
            }
        }
        return '<tr><td class="cs-pad" style="padding:' . $padding . '"><img src="' . $this->escAttr($url) . '" alt="" style="display:block;width:100%;max-width:100%;height:auto;border:0"></td></tr>';
    }

    protected function assetUsageReasons($assetId)
    {
        $assetId = (int) $assetId;
        $reasons = array();
        $pattern = '/"(asset_id|cover_asset_id|header_image_asset_id|footer_image_asset_id|logo_asset_id)"\s*:\s*' . $assetId . '\b/';
        $needle = 'templates/assets/' . $assetId;
        foreach ($this->model->templateImageSources() as $template) {
            if (isset($template['logo_asset_id']) && (int) $template['logo_asset_id'] === $assetId) {
                $reasons[] = 'It is the logo for "' . $template['name'] . '".';
                continue;
            }
            $blob = (isset($template['body_html']) ? (string) $template['body_html'] : '')
                . (isset($template['layout_json']) ? (string) $template['layout_json'] : '');
            if (strpos($blob, $needle) !== false || preg_match($pattern, $blob)) {
                $reasons[] = 'It is used by the template "' . $template['name'] . '".';
            }
        }
        if ($this->model->messageReferencesAsset($assetId)) {
            $reasons[] = 'A stored email message still references this file.';
        }
        return $reasons;
    }

    protected function color($value)
    {
        $value = trim((string) $value);
        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : '';
    }

    protected function clip($value, $length)
    {
        $value = trim((string) $value);
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $length);
        }
        return substr($value, 0, $length);
    }

    protected function escText($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    protected function escAttr($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    protected function boundInt($value, $fallback, $min, $max)
    {
        if ($value === null || $value === '') {
            return (int) $fallback;
        }
        $number = (int) $value;
        if ($number < $min) {
            return (int) $min;
        }
        if ($number > $max) {
            return (int) $max;
        }
        return $number;
    }

    protected function logoTag($src, array $layout)
    {
        $width = isset($layout['logo_width']) ? $this->boundInt($layout['logo_width'], 28, 20, 600) : 28;
        $height = isset($layout['logo_height']) ? $this->boundInt($layout['logo_height'], 28, 20, 300) : 28;

        return '<img class="cs-logo" src="' . $this->escAttr($src) . '" alt="" width="' . $width . '" height="' . $height
            . '" style="display:inline-block;width:' . $width . 'px;max-width:100%;height:auto;vertical-align:middle;margin-right:8px">';
    }

    protected function detectVectorLogo($path, $name)
    {
        $ext = strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
        $head = @file_get_contents($path, false, null, 0, 8192);
        if (!is_string($head) || $head === '') {
            return '';
        }
        if (strncmp($head, "PK", 2) === 0 && $ext === 'ai') {
            throw new \RuntimeException('This Illustrator file is packaged and cannot be converted on this server. Export a PDF-compatible AI file or a PNG. The logo was not saved.');
        }
        $variant = $this->aiVariant($head);
        if ($variant === 'pdf' || $variant === 'ps') {
            return 'ai';
        }
        if ($ext === 'ai') {
            throw new \RuntimeException('This file is not a supported Adobe Illustrator file. PDF-compatible or PostScript AI files can be converted when ImageMagick or Ghostscript is installed. The logo was not saved.');
        }
        if ($ext === 'svg' || stripos($head, '<svg') !== false) {
            $svg = @file_get_contents($path);
            $this->assertSafeSvg(is_string($svg) ? $svg : '');
            return 'svg';
        }
        return '';
    }

    protected function aiVariant($head)
    {
        if (strncmp($head, '%PDF-', 5) === 0) {
            return 'pdf';
        }
        if (strncmp($head, '%!PS-Adobe', 10) === 0) {
            return 'ps';
        }
        if (strncmp($head, "\xC5\xD0\xD3\xC6", 4) === 0) {
            return 'ps';
        }
        return '';
    }

    protected function assertSafeSvg($svg)
    {
        if (!is_string($svg) || trim($svg) === '' || strpos($svg, "\0") !== false) {
            throw new \RuntimeException('This SVG file is malformed.');
        }
        if (preg_match('/<!DOCTYPE|<!ENTITY|<script\b|<foreignObject\b|<iframe\b|<embed\b|<object\b|<handler\b|javascript:|vbscript:|data:text\/html|<\?php|\son[a-z]+\s*=/i', $svg)) {
            throw new \RuntimeException('This SVG file contains active or unsafe content and was rejected.');
        }
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $parsed = $dom->loadXML($svg, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$parsed || !$dom->documentElement || strtolower($dom->documentElement->localName) !== 'svg') {
            throw new \RuntimeException('This SVG file is malformed.');
        }
        $blocked = array('script', 'foreignobject', 'iframe', 'embed', 'object', 'audio', 'video', 'canvas', 'link', 'meta', 'handler', 'set');
        foreach ($dom->getElementsByTagName('*') as $node) {
            if (in_array(strtolower($node->localName), $blocked, true)) {
                throw new \RuntimeException('This SVG file contains active or unsafe content and was rejected.');
            }
            if (!$node->hasAttributes()) {
                continue;
            }
            foreach ($node->attributes as $attr) {
                $attrName = strtolower($attr->nodeName);
                $value = trim($attr->nodeValue);
                if (strpos($attrName, 'on') === 0 || preg_match('/javascript:|vbscript:|expression\s*\(/i', $value)) {
                    throw new \RuntimeException('This SVG file contains active or unsafe content and was rejected.');
                }
                $isRef = $attrName === 'href' || $attrName === 'src' || substr($attrName, -5) === ':href';
                if ($isRef && $value !== '' && strpos($value, '#') !== 0) {
                    $dataImage = preg_match('#^data:image/(png|jpeg);base64,#i', $value);
                    if (!$dataImage) {
                        throw new \RuntimeException('This SVG file contains an external or unsafe reference and was rejected.');
                    }
                }
                if (($attrName === 'style' || $isRef) && preg_match('/url\s*\(|@import/i', $value)) {
                    throw new \RuntimeException('This SVG file contains an external or unsafe reference and was rejected.');
                }
            }
        }
    }

    protected function convertLogoToPng($source, $dest, $vector)
    {
        $binary = $vector === 'ai' ? $this->aiConverter() : $this->svgConverter();
        if ($binary === '') {
            if ($vector === 'ai') {
                throw new \RuntimeException('AI conversion is not configured on this server. Install ImageMagick or Ghostscript, then upload the file again. The logo was not saved.');
            }
            throw new \RuntimeException('SVG conversion is not configured on this server. Install ImageMagick, librsvg, or Inkscape, then upload the file again. The logo was not saved.');
        }
        $base = strtolower(basename($binary));
        if (strpos($base, 'magick') !== false) {
            $args = array($binary, '-limit', 'memory', '64MB', '-limit', 'map', '128MB', '-limit', 'time', '15', '-density', '144', '-background', 'none', '-resize', '1600x1600>', $source, 'PNG32:' . $dest);
        } elseif (strpos($base, 'rsvg-convert') !== false) {
            $args = array($binary, '-o', $dest, $source);
        } elseif (strpos($base, 'inkscape') !== false) {
            $args = array($binary, $source, '--export-type=png', '--export-filename=' . $dest);
        } else {
            $args = array($binary, '-q', '-dSAFER', '-dBATCH', '-dNOPAUSE', '-sDEVICE=pngalpha', '-r144', '-dFirstPage=1', '-dLastPage=1', '-sOutputFile=' . $dest, $source);
        }
        $this->runConverter($args, dirname($dest));
        if (!is_file($dest) || (int) filesize($dest) < 8) {
            throw new \RuntimeException('The logo could not be converted to PNG. The file was not saved.');
        }
    }

    protected function svgConverter()
    {
        return $this->commandPath(
            array('magick', 'rsvg-convert', 'inkscape'),
            array(
                'C:/Program Files/ImageMagick*/magick.exe',
                'C:/Program Files/Inkscape/bin/inkscape.exe'
            )
        );
    }

    protected function aiConverter()
    {
        return $this->commandPath(
            array('magick', 'gswin64c', 'gswin32c', 'gs'),
            array(
                'C:/Program Files/ImageMagick*/magick.exe',
                'C:/Program Files/gs/gs*/bin/gswin64c.exe',
                'C:/Program Files/gs/gs*/bin/gswin32c.exe'
            )
        );
    }

    protected function commandPath(array $names, array $globs)
    {
        foreach ($names as $name) {
            $found = $this->whichCommand($name);
            if ($found !== '') {
                return $found;
            }
        }
        foreach ($globs as $pattern) {
            $matches = glob($pattern);
            if (!is_array($matches)) {
                continue;
            }
            foreach ($matches as $match) {
                if (is_file($match)) {
                    return $match;
                }
            }
        }
        return '';
    }

    protected function whichCommand($name)
    {
        if (!preg_match('/^[A-Za-z0-9._-]+$/', (string) $name) || strtolower($name) === 'convert') {
            return '';
        }
        $output = array();
        $code = 1;
        @exec('where ' . $name . ' 2>NUL', $output, $code);
        if ($code !== 0 || empty($output[0])) {
            return '';
        }
        $path = trim($output[0]);
        if (stripos($path, 'system32\\convert.exe') !== false || !is_file($path)) {
            return '';
        }
        return $path;
    }

    protected function runConverter(array $args, $cwd)
    {
        $process = proc_open($args, array(
            0 => array('pipe', 'r'),
            1 => array('pipe', 'w'),
            2 => array('pipe', 'w')
        ), $pipes, $cwd, array('MAGICK_THREAD_LIMIT' => '1'));
        if (!is_resource($process)) {
            throw new \RuntimeException('The logo could not be converted to PNG. The file was not saved.');
        }
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $started = time();
        $code = 1;
        while (true) {
            $status = proc_get_status($process);
            if (empty($status['running'])) {
                $code = (int) $status['exitcode'];
                break;
            }
            if ((time() - $started) > 20) {
                proc_terminate($process);
                fclose($pipes[1]);
                fclose($pipes[2]);
                proc_close($process);
                throw new \RuntimeException('Logo conversion took too long and was stopped. The file was not saved.');
            }
            usleep(100000);
        }
        stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);
        if ($code !== 0) {
            throw new \RuntimeException('The logo could not be converted to PNG. The file was not saved.');
        }
    }

    public function normalizeContentBlocks(array $posted)
    {
        $rawBlocks = isset($posted['blocks']) && is_array($posted['blocks']) ? $posted['blocks'] : (isset($posted[0]) ? $posted : array());
        $defaults = $this->normalizeAppearance(isset($posted['defaults']) && is_array($posted['defaults']) ? $posted['defaults'] : array(), true);
        $blocks = array();
        $imageCards = 0;
        $seen = array();
        foreach ($rawBlocks as $block) {
            if (!is_array($block)) {
                continue;
            }
            $type = isset($block['type']) ? (string) $block['type'] : '';
            if (!in_array($type, array('image_only', 'image_text', 'callout', 'text', 'button'), true)) {
                continue;
            }
            $id = isset($block['id']) ? (string) $block['id'] : '';
            if (!preg_match('/^card_[a-z0-9]{6,24}$/', $id) || isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            if (in_array($type, array('image_only', 'image_text', 'callout'), true)) {
                $imageCards++;
                if ($imageCards > 10) {
                    throw new \RuntimeException('This template can contain up to 10 content cards.');
                }
            }
            $content = isset($block['content']) && is_array($block['content']) ? $block['content'] : array();
            $assetId = isset($block['asset_id']) ? (int) $block['asset_id'] : 0;
            $coverId = isset($block['cover_asset_id']) ? (int) $block['cover_asset_id'] : 0;
            if ($assetId > 0 && !$this->imageAsset($assetId)) {
                $assetId = 0;
            }
            if ($coverId > 0 && !$this->imageAsset($coverId)) {
                $coverId = 0;
            }
            $blocks[] = array(
                'id' => $id,
                'type' => $type,
                'asset_id' => $assetId,
                'cover_asset_id' => $coverId,
                'content' => array(
                    'alt' => $this->clip(isset($content['alt']) ? $content['alt'] : '', 180),
                    'link' => $this->safeCardUrl(isset($content['link']) ? $content['link'] : ''),
                    'heading' => $this->clip(isset($content['heading']) ? $content['heading'] : '', 180),
                    'text' => $this->clip(isset($content['text']) ? $content['text'] : '', 4000),
                    'button' => $this->clip(isset($content['button']) ? $content['button'] : '', 80),
                    'button_url' => $this->safeCardUrl(isset($content['button_url']) ? $content['button_url'] : ''),
                    'caption' => $this->clip(isset($content['caption']) ? $content['caption'] : '', 240),
                    'show_caption' => empty($content['show_caption']) ? 0 : 1,
                    'icon' => in_array(isset($content['icon']) ? $content['icon'] : '', array('none', 'info', 'clock'), true) ? $content['icon'] : 'none',
                    'html' => $this->sanitizeHtml(isset($content['html']) ? (string) $content['html'] : '')
                ),
                'appearance' => $this->normalizeAppearance(isset($block['appearance']) && is_array($block['appearance']) ? $block['appearance'] : array(), false)
            );
        }
        return array('blocks' => $blocks, 'defaults' => $defaults);
    }

    protected function imageAsset($id)
    {
        $asset = $this->model->findAsset((int) $id);
        return $asset && $asset['kind'] !== 'pdf';
    }

    protected function resolveCardUrl($value, array $safe)
    {
        $value = trim((string) $value);
        if (preg_match('/^\{\{([a-z0-9_]+)\}\}$/', $value, $match)) {
            $key = $match[1];
            return isset($safe[$key]) && $safe[$key] !== '' ? (string) $safe[$key] : '#';
        }
        return $value;
    }

    protected function safeCardUrl($value)
    {
        $value = trim((string) $value);
        if ($value === '' || preg_match('/^\{\{(ticket_link|customer_portal_link|company_website)\}\}$/', $value)) {
            return $value;
        }
        if (preg_match('#^https?://#i', $value) && stripos($value, 'javascript:') === false) {
            return $this->clip($value, 500);
        }
        return '';
    }

    protected function normalizeAppearance(array $appearance, $allowEmpty)
    {
        $base = array(
            'style' => 'minimal',
            'background' => '#ffffff',
            'border_color' => '#e5e7eb',
            'border_width' => 1,
            'border_radius' => 12,
            'padding' => 12,
            'gap' => 12,
            'image_width' => '100%',
            'image_height' => 'auto',
            'fit' => 'contain',
            'alignment' => 'center',
            'layout' => 'image_left',
            'split' => 40,
            'column_gap' => 'medium',
            'heading_color' => '#111827',
            'text_color' => '#374151',
            'button_bg' => '#ea580c',
            'button_text' => '#ffffff'
        );
        if ($allowEmpty && count($appearance) === 0) {
            return $base;
        }
        $styles = array('minimal', 'soft', 'elevated', 'editorial');
        $fits = array('contain', 'cover', 'stretch', 'original');
        $aligns = array('left', 'center', 'right');
        $layouts = array('image_left', 'image_right', 'image_top', 'text_top');
        $base['style'] = in_array(isset($appearance['style']) ? $appearance['style'] : '', $styles, true) ? $appearance['style'] : 'minimal';
        foreach (array('background', 'border_color', 'heading_color', 'text_color', 'button_bg', 'button_text') as $key) {
            $color = $this->color(isset($appearance[$key]) ? $appearance[$key] : '');
            if ($color !== '') {
                $base[$key] = $color;
            }
        }
        $base['border_width'] = $this->boundInt(isset($appearance['border_width']) ? $appearance['border_width'] : 1, 1, 0, 4);
        $base['border_radius'] = $this->boundInt(isset($appearance['border_radius']) ? $appearance['border_radius'] : 12, 12, 0, 24);
        $base['padding'] = $this->boundInt(isset($appearance['padding']) ? $appearance['padding'] : 12, 12, 0, 40);
        $base['gap'] = $this->boundInt(isset($appearance['gap']) ? $appearance['gap'] : 12, 12, 0, 40);
        $base['fit'] = in_array(isset($appearance['fit']) ? $appearance['fit'] : '', $fits, true) ? $appearance['fit'] : 'contain';
        $base['alignment'] = in_array(isset($appearance['alignment']) ? $appearance['alignment'] : '', $aligns, true) ? $appearance['alignment'] : 'center';
        $base['layout'] = in_array(isset($appearance['layout']) ? $appearance['layout'] : '', $layouts, true) ? $appearance['layout'] : 'image_left';
        $split = isset($appearance['split']) ? (int) $appearance['split'] : 40;
        $base['split'] = in_array($split, array(30, 40, 50, 60, 70), true) ? $split : 40;
        $columnGaps = array('none', 'small', 'medium', 'large');
        $base['column_gap'] = in_array(isset($appearance['column_gap']) ? $appearance['column_gap'] : '', $columnGaps, true) ? $appearance['column_gap'] : 'medium';
        $base['image_width'] = $this->cardMeasure(isset($appearance['image_width']) ? $appearance['image_width'] : '100%', true);
        $base['image_height'] = $this->cardMeasure(isset($appearance['image_height']) ? $appearance['image_height'] : 'auto', false);
        foreach ($appearance as $key => $value) {
            if (array_key_exists($key, $base) || is_array($value) || is_object($value)) {
                continue;
            }
            if (is_string($value)) {
                $base[$key] = $this->clip($value, 80);
            } elseif (is_int($value) || is_float($value)) {
                $base[$key] = $value;
            }
        }
        return $base;
    }

    protected function cardMeasure($value, $isWidth)
    {
        $value = trim((string) $value);
        if (!$isWidth && ($value === '' || strtolower($value) === 'auto')) {
            return 'auto';
        }
        if ($isWidth && preg_match('/^([0-9]{1,3})%$/', $value, $match)) {
            $number = (int) $match[1];
            if ($number < 10) {
                $number = 10;
            }
            if ($number > 100) {
                $number = 100;
            }
            return $number . '%';
        }
        if (preg_match('/^([0-9]{1,4})px$/', $value, $match)) {
            $number = (int) $match[1];
            if ($number < 20) {
                $number = 20;
            }
            if ($number > ($isWidth ? 600 : 400)) {
                $number = $isWidth ? 600 : 400;
            }
            return $number . 'px';
        }
        return $isWidth ? '100%' : 'auto';
    }

    protected function renderContentBlocks(array $blocks, $embedImages, array $safe, $audience)
    {
        $html = '';
        foreach ($blocks as $block) {
            $look = $block['appearance'];
            $inner = '';
            if ($block['type'] === 'text') {
                $inner = $this->mergeHtml($block['content']['html'], $safe, $audience);
            } elseif ($block['type'] === 'button') {
                $label = $block['content']['button'] !== '' ? $block['content']['button'] : 'View Your Ticket';
                $href = $this->resolveCardUrl($block['content']['button_url'] !== '' ? $block['content']['button_url'] : '{{ticket_link}}', $safe);
                $inner = '<p style="text-align:center;margin:0"><a class="cs-btn" data-cs-button="ticket" href="' . $this->escAttr($href) . '" style="display:inline-block;max-width:100%;padding:12px 18px;background:' . $this->escAttr($look['button_bg']) . ';color:' . $this->escAttr($look['button_text']) . ';text-decoration:none;border-radius:6px;font-weight:700;line-height:1.3">' . $this->escText($label) . '</a></p>';
            } elseif ($block['type'] === 'callout' || $block['type'] === 'image_text' || $block['type'] === 'image_only') {
                $inner = $this->renderCardInner($block, false, $safe, $audience);
            }
            if ($inner === '' && $block['type'] !== 'image_only') {
                continue;
            }
            $border = 'border:' . (int) $look['border_width'] . 'px solid ' . $this->escAttr($look['border_color']) . ';';
            $elevate = $look['style'] === 'elevated' ? 'box-shadow:0 8px 24px rgba(15,23,42,.12);' : '';
            $html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 ' . (int) $look['gap'] . 'px;background:' . $this->escAttr($look['background']) . ';' . $border . $elevate . 'border-radius:' . (int) $look['border_radius'] . 'px"><tr><td class="cs-card-pad" style="padding:' . (int) $look['padding'] . 'px">' . $inner . '</td></tr></table>';
        }
        return $html;
    }

    protected function renderCardInner(array $block, $embedImages, array $safe, $audience)
    {
        $content = $block['content'];
        $look = $block['appearance'];
        $layout = isset($look['layout']) ? $look['layout'] : 'image_left';
        $horizontal = $layout === 'image_left' || $layout === 'image_right';
        $image = $this->cardImageHtml($block, $embedImages, $safe, $horizontal);
        $text = '';
        if ($block['type'] !== 'image_only' || !empty($content['show_caption'])) {
            $heading = $block['type'] === 'image_only' ? $content['caption'] : $content['heading'];
            $body = $block['type'] === 'image_only' ? '' : $this->mergePlain($content['text'], $safe, true);
            if ($heading !== '') {
                $text .= '<p style="margin:0 0 6px;font-size:16px;font-weight:750;color:' . $this->escAttr($look['heading_color']) . '">' . $this->escText($this->mergePlain($heading, $safe)) . '</p>';
            }
            if ($body !== '') {
                $text .= '<p style="margin:0 0 8px;color:' . $this->escAttr($look['text_color']) . '">' . nl2br($this->escText($body)) . '</p>';
            }
            if ($block['type'] === 'image_text' || $block['type'] === 'callout') {
                $rich = trim(str_replace("\xc2\xa0", ' ', strip_tags(isset($content['html']) ? $content['html'] : '')));
                if ($rich !== '') {
                    $text = '';
                    if ($heading !== '') {
                        $text .= '<p style="margin:0 0 6px;font-size:16px;font-weight:750;color:' . $this->escAttr($look['heading_color']) . '">' . $this->escText($this->mergePlain($heading, $safe)) . '</p>';
                    }
                    $text .= '<div style="margin:0;color:' . $this->escAttr($look['text_color']) . '">' . $this->mergeHtml($content['html'], $safe, $audience) . '</div>';
                }
            }
            if ($content['button'] !== '' && $content['button_url'] !== '') {
                $href = $this->resolveCardUrl($content['button_url'] !== '' ? $content['button_url'] : '{{ticket_link}}', $safe);
                $text .= '<p style="margin:8px 0 0"><a class="cs-btn" data-cs-button="ticket" href="' . $this->escAttr($href) . '" style="display:inline-block;max-width:100%;padding:10px 18px;background:' . $this->escAttr($look['button_bg']) . ';color:' . $this->escAttr($look['button_text']) . ';text-decoration:none;border-radius:6px;font-weight:700;line-height:1.3">' . $this->escText($content['button']) . '</a></p>';
            }
        }
        if ($block['type'] === 'callout') {
            $icon = $content['icon'] === 'clock' ? '&#9719;' : ($content['icon'] === 'info' ? '&#9432;' : '');
            if ($icon === '') {
                return '<div class="cs-copy" style="font-size:14px;line-height:1.5">' . $text . '</div>';
            }
            return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>'
                . '<td class="cs-icon" width="28" valign="top" style="width:28px;padding:0 8px 0 0;font-size:18px;line-height:1.4;color:' . $this->escAttr($look['heading_color']) . '">' . $icon . '</td>'
                . '<td valign="top" class="cs-copy" style="font-size:14px;line-height:1.5">' . $text . '</td>'
                . '</tr></table>';
        }
        if ($block['type'] === 'image_only') {
            return $image . $text;
        }
        $split = isset($look['split']) ? (int) $look['split'] : 40;
        if (!in_array($split, array(30, 40, 50, 60, 70), true)) {
            $split = 40;
        }
        $gapName = isset($look['column_gap']) ? $look['column_gap'] : 'medium';
        $gapPx = $gapName === 'none' ? 0 : ($gapName === 'small' ? 8 : ($gapName === 'large' ? 24 : 16));
        if ($horizontal) {
            $imageBlock = '<div class="cs-copy">' . $image . '</div>';
            $textBlock = '<div class="cs-copy" style="font-size:14px;line-height:1.5">' . $text . '</div>';
            if ($layout === 'image_right') {
                return $this->hybridPair($textBlock, 100 - $split, $imageBlock, $split, $gapPx);
            }
            return $this->hybridPair($imageBlock, $split, $textBlock, 100 - $split, $gapPx);
        }
        $space = ($image !== '' && $text !== '') ? '<div style="height:' . $gapPx . 'px;line-height:' . $gapPx . 'px;font-size:1px">&nbsp;</div>' : '';
        if ($layout === 'text_top') {
            return $text . $space . $image;
        }
        return $image . $space . $text;
    }

    protected function cardImageHtml(array $block, $embedImages, array $safe, $fitColumn = false)
    {
        $assetId = ($block['appearance']['fit'] === 'cover' && !empty($block['cover_asset_id'])) ? (int) $block['cover_asset_id'] : (int) $block['asset_id'];
        if ($assetId < 1) {
            return '';
        }
        $url = site_url('customer-support/email/templates/assets/' . $assetId);
        if ($embedImages) {
            $embedded = $this->embedOneUrl($url);
            if ($embedded !== '') {
                $url = $embedded;
            }
        }
        $look = $block['appearance'];
        $width = $look['image_width'];
        $height = $look['image_height'];
        $fit = $look['fit'];
        if ($fitColumn) {
            $heightCss = ($height === 'auto' && $fit === 'cover') ? '180px' : ($height === 'auto' ? 'auto' : $height);
            $objectFit = $fit === 'cover' ? 'cover' : ($fit === 'stretch' ? 'fill' : 'contain');
            if ($fit === 'original') {
                $size = 'width:auto;max-width:100%;height:auto';
            } else {
                $size = 'width:' . $width . ';max-width:100%;height:' . $heightCss . ';object-fit:' . $objectFit;
            }
        } elseif ($fit === 'original') {
            $size = 'max-width:100%;height:auto;width:auto';
        } elseif ($fit === 'stretch') {
            $size = 'width:' . $width . ';max-width:100%;height:' . ($height === 'auto' ? 'auto' : $height);
        } elseif ($fit === 'cover') {
            $size = 'width:' . $width . ';max-width:100%;height:' . ($height === 'auto' ? '180px' : $height) . ';object-fit:cover';
        } else {
            $size = 'width:' . $width . ';max-width:100%;height:' . ($height === 'auto' ? 'auto' : $height) . ';object-fit:contain';
        }
        $margin = $look['alignment'] === 'center' ? '0 auto' : ($look['alignment'] === 'right' ? '0 0 0 auto' : '0');
        $img = '<img class="cs-photo" src="' . $this->escAttr($url) . '" alt="' . $this->escAttr($block['content']['alt']) . '" style="display:block;border:0;' . $size . ';margin:' . $margin . ';border-radius:' . (int) $look['border_radius'] . 'px">';
        if ($block['content']['link'] !== '') {
            $img = '<a href="' . $this->escAttr($this->resolveCardUrl($block['content']['link'], $safe)) . '">' . $img . '</a>';
        }
        return $img;
    }
}
