<?php

namespace App\Services\finance;

use Config\Finance_Database;

/**
 * Formatted voucher print / PDF HTML with status watermark and template snapshot.
 * PHP 7.4.33 compatible.
 */
class FinanceVoucherPrintService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    public function __construct($db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
        $this->ensureTemplatesTable();
    }

    public function ensureTemplatesTable(): void
    {
        try {
            $this->db->query("CREATE TABLE IF NOT EXISTS `finance_voucher_print_templates` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `company_id` INT UNSIGNED NOT NULL,
                `branch_id` INT UNSIGNED NULL,
                `voucher_type` VARCHAR(40) NOT NULL DEFAULT 'journal',
                `template_name` VARCHAR(120) NOT NULL,
                `paper_size` VARCHAR(20) NOT NULL DEFAULT 'A4',
                `orientation` VARCHAR(20) NOT NULL DEFAULT 'portrait',
                `is_default` TINYINT(1) NOT NULL DEFAULT 0,
                `header_json` TEXT NULL,
                `footer_json` TEXT NULL,
                `config_json` TEXT NULL,
                `version` INT UNSIGNED NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_fin_print_tpl_company_type` (`company_id`, `voucher_type`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (\Throwable $e) {
            // ignore
        }
        $this->ensureVoucherPrintColumns();
    }

    protected function ensureVoucherPrintColumns(): void
    {
        if (!$this->db->tableExists('finance_vouchers')) {
            return;
        }
        foreach (array(
            'print_template_id' => "ALTER TABLE `finance_vouchers` ADD COLUMN `print_template_id` INT UNSIGNED NULL DEFAULT NULL",
            'print_template_version' => "ALTER TABLE `finance_vouchers` ADD COLUMN `print_template_version` INT UNSIGNED NULL DEFAULT NULL",
        ) as $col => $sql) {
            try {
                if (!$this->db->fieldExists($col, 'finance_vouchers')) {
                    $this->db->query($sql);
                }
            } catch (\Throwable $e) {
            }
        }
    }

    public function listTemplates(int $companyId, $voucherType = ''): array
    {
        $this->ensureTemplatesTable();
        $this->seedDefaults($companyId);
        if (!$this->db->tableExists('finance_voucher_print_templates')) {
            return array();
        }
        $builder = $this->db->table('finance_voucher_print_templates')->where('company_id', $companyId);
        if ($voucherType !== '') {
            $builder->where('voucher_type', strtolower((string) $voucherType));
        }
        return $builder->orderBy('voucher_type', 'ASC')->orderBy('is_default', 'DESC')->orderBy('template_name', 'ASC')->get()->getResultArray();
    }

    public function saveTemplate(int $companyId, array $payload): array
    {
        $this->ensureTemplatesTable();
        $voucherType = strtolower(trim((string) ($payload['voucher_type'] ?? 'sales')));
        $config = $this->normalizeConfig($payload);
        $id = (int) ($payload['id'] ?? 0);
        $now = date('Y-m-d H:i:s');
        if ($id <= 0 && $this->db->tableExists('finance_voucher_print_templates')) {
            $existingDefault = $this->db->table('finance_voucher_print_templates')
                ->where('company_id', $companyId)
                ->where('voucher_type', $voucherType)
                ->where('is_default', 1)
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();
            if ($existingDefault) {
                $id = (int) ($existingDefault['id'] ?? 0);
            }
        }
        $row = array(
            'company_id' => $companyId,
            'voucher_type' => $voucherType,
            'template_name' => trim((string) ($payload['template_name'] ?? $this->themeLabel($config['theme']))),
            'paper_size' => $config['printer'] === 'thermal' ? '80mm' : (trim((string) ($payload['paper_size'] ?? 'A4')) ?: 'A4'),
            'orientation' => $config['orientation'],
            'is_default' => !empty($payload['is_default']) ? 1 : 1,
            'header_json' => json_encode($config['header']),
            'footer_json' => json_encode($payload['footer'] ?? array()),
            'config_json' => json_encode($config),
            'updated_at' => $now,
        );
        if ($id > 0) {
            $existing = $this->db->table('finance_voucher_print_templates')->where('id', $id)->where('company_id', $companyId)->get(1)->getRowArray();
            $row['version'] = (int) ($existing['version'] ?? 1) + 1;
            $this->db->table('finance_voucher_print_templates')->where('id', $id)->where('company_id', $companyId)->update($row);
        } else {
            $row['version'] = 1;
            $row['created_at'] = $now;
            $this->db->table('finance_voucher_print_templates')->insert($row);
            $id = (int) $this->db->insertID();
        }
        if (!empty($row['is_default'])) {
            $this->db->table('finance_voucher_print_templates')
                ->where('company_id', $companyId)
                ->where('voucher_type', $row['voucher_type'])
                ->where('id !=', $id)
                ->update(array('is_default' => 0));
        }
        $saved = $this->db->table('finance_voucher_print_templates')->where('id', $id)->get(1)->getRowArray();
        return array('success' => true, 'message' => 'Template saved.', 'row' => $saved ?: $row);
    }

    public function renderVoucher(int $companyId, int $voucherId, $templateId = 0, $themeOverride = ''): array
    {
        $model = new \App\Models\finance\FinanceVouchersModel($this->db);
        $voucher = $model->getVoucherWithLines($companyId, $voucherId);
        if (!$voucher) {
            return array('success' => false, 'message' => 'Voucher not found.', 'html' => '');
        }
        $templates = $this->listTemplates($companyId, (string) ($voucher['voucher_type'] ?? ''));
        $template = null;
        if ((int) $templateId > 0) {
            foreach ($templates as $row) {
                if ((int) ($row['id'] ?? 0) === (int) $templateId) {
                    $template = $row;
                    break;
                }
            }
        }
        if (!$template) {
            foreach ($templates as $row) {
                if (!empty($row['is_default'])) {
                    $template = $row;
                    break;
                }
            }
        }
        if (!$template && !empty($templates[0])) {
            $template = $templates[0];
        }
        $themeOverride = strtolower(trim((string) $themeOverride));
        if ($themeOverride !== '' && is_array($template)) {
            $cfg = $this->parseConfig($template);
            $cfg['theme'] = $themeOverride;
            $cfg = $this->normalizeConfig($cfg);
            $template['config_json'] = json_encode($cfg);
            $template['orientation'] = $cfg['orientation'];
            $template['paper_size'] = $cfg['printer'] === 'thermal' ? '80mm' : (string) ($template['paper_size'] ?? 'A4');
            $template['template_name'] = $this->themeLabel($cfg['theme']);
        }

        $status = strtolower((string) ($voucher['status'] ?? 'draft'));
        $watermark = '';
        if ($status === 'draft') {
            $watermark = 'DRAFT';
        } elseif ($status === 'pending_approval') {
            $watermark = 'PENDING APPROVAL';
        } elseif ($status === 'reversed') {
            $watermark = 'REVERSED';
        } elseif ($status === 'rejected' || $status === 'cancelled') {
            $watermark = strtoupper($status);
        }

        $company = $this->companyProfile($companyId);
        $config = $this->parseConfig($template ?: array());
        if (!empty($config['company']) && is_array($config['company'])) {
            foreach (array('name', 'address', 'email', 'phone', 'gstin') as $key) {
                if (trim((string) ($config['company'][$key] ?? '')) !== '') {
                    $company[$key] = trim((string) $config['company'][$key]);
                }
            }
        }
        $html = $this->buildHtml($company, $voucher, $template ?: array(), $watermark);
        $this->snapshotPrint($companyId, $voucherId, $template ?: array());

        return array(
            'success' => true,
            'html' => $html,
            'template' => $template,
            'watermark' => $watermark,
            'voucher_no' => (string) ($voucher['voucher_no'] ?? ''),
        );
    }

    public function designerPayload(int $companyId, $voucherType = 'sales'): array
    {
        $voucherType = strtolower(trim((string) $voucherType));
        if ($voucherType === '') {
            $voucherType = 'sales';
        }
        $rows = $this->listTemplates($companyId, $voucherType);
        $saved = !empty($rows[0]) ? $rows[0] : array();
        foreach ($rows as $row) {
            if (!empty($row['is_default'])) {
                $saved = $row;
                break;
            }
        }
        return array(
            'company' => $this->companyProfile($companyId),
            'catalog' => $this->themeCatalog(),
            'saved' => $saved,
            'config' => $this->parseConfig($saved),
            'voucher_type' => $voucherType,
        );
    }

    public function previewHtml(int $companyId, array $payload): string
    {
        $config = $this->normalizeConfig($payload);
        $template = array(
            'template_name' => $this->themeLabel($config['theme']),
            'version' => 1,
            'paper_size' => $config['printer'] === 'thermal' ? '80mm' : 'A4',
            'orientation' => $config['orientation'],
            'config_json' => json_encode($config),
            'header_json' => json_encode($config['header']),
        );
        $company = $this->companyProfile($companyId);
        foreach (array('name', 'address', 'email', 'phone', 'gstin', 'logo') as $key) {
            if (isset($payload['company'][$key]) && trim((string) $payload['company'][$key]) !== '') {
                $company[$key] = trim((string) $payload['company'][$key]);
            }
        }
        $voucher = $this->sampleVoucher((string) ($payload['voucher_type'] ?? 'sales'));
        return $this->buildHtml($company, $voucher, $template, '');
    }

    public function themeCatalog(): array
    {
        return array(
            array('key' => 'landscape1', 'name' => 'Landscape Theme 1', 'printer' => 'regular', 'orientation' => 'landscape', 'accent' => '#2563eb'),
            array('key' => 'landscape2', 'name' => 'Landscape Theme 2', 'printer' => 'regular', 'orientation' => 'landscape', 'accent' => '#0f766e'),
            array('key' => 'gst1', 'name' => 'GST Theme 1', 'printer' => 'regular', 'orientation' => 'portrait', 'accent' => '#6d5cae'),
            array('key' => 'gst2', 'name' => 'GST Theme 2', 'printer' => 'regular', 'orientation' => 'portrait', 'accent' => '#1d4ed8'),
            array('key' => 'classic', 'name' => 'Classic', 'printer' => 'regular', 'orientation' => 'portrait', 'accent' => '#111827'),
            array('key' => 'compact', 'name' => 'Compact', 'printer' => 'regular', 'orientation' => 'portrait', 'accent' => '#334155'),
            array('key' => 'thermal', 'name' => 'Thermal Receipt', 'printer' => 'thermal', 'orientation' => 'portrait', 'accent' => '#111827'),
        );
    }

    protected function snapshotPrint(int $companyId, int $voucherId, array $template): void
    {
        if (!$this->db->tableExists('finance_vouchers') || empty($template['id'])) {
            return;
        }
        $update = array();
        if ($this->db->fieldExists('print_template_id', 'finance_vouchers')) {
            $update['print_template_id'] = (int) $template['id'];
        }
        if ($this->db->fieldExists('print_template_version', 'finance_vouchers')) {
            $update['print_template_version'] = (int) ($template['version'] ?? 1);
        }
        if (!empty($update)) {
            $this->db->table('finance_vouchers')->where('company_id', $companyId)->where('id', $voucherId)->update($update);
        }
    }

    protected function seedDefaults(int $companyId): void
    {
        if ($companyId <= 0 || !$this->db->tableExists('finance_voucher_print_templates')) {
            return;
        }
        $count = (int) $this->db->table('finance_voucher_print_templates')->where('company_id', $companyId)->countAllResults();
        if ($count > 0) {
            return;
        }
        $types = array(
            'sales' => 'GST Theme 1',
            'purchase' => 'GST Theme 1',
            'payment' => 'Classic',
            'receipt' => 'Classic',
            'journal' => 'Classic',
            'contra' => 'Compact',
            'credit_note' => 'GST Theme 1',
            'debit_note' => 'GST Theme 1',
        );
        $now = date('Y-m-d H:i:s');
        foreach ($types as $type => $name) {
            $config = $this->normalizeConfig(array(
                'theme' => $type === 'contra' ? 'compact' : (($type === 'payment' || $type === 'receipt' || $type === 'journal') ? 'classic' : 'gst1'),
                'voucher_type' => $type,
            ));
            $this->db->table('finance_voucher_print_templates')->insert(array(
                'company_id' => $companyId,
                'voucher_type' => $type,
                'template_name' => $name,
                'paper_size' => 'A4',
                'orientation' => $config['orientation'],
                'is_default' => 1,
                'header_json' => json_encode($config['header']),
                'config_json' => json_encode($config),
                'version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ));
        }
    }

    public function companyProfile(int $companyId): array
    {
        $row = array();
        if ($this->db->tableExists('finance_companies')) {
            $builder = $this->db->table('finance_companies fc')->select('fc.*');
            if ($this->db->tableExists('finance_company_settings')) {
                $builder->select('fc.*, fcs.logo_path, fcs.email AS set_email, fcs.phone AS set_phone, fcs.gstin AS set_gstin, fcs.address_line, fcs.city, fcs.state, fcs.country', false)
                    ->join('finance_company_settings fcs', 'fcs.company_id = fc.id', 'left');
            }
            $row = $builder->where('fc.id', $companyId)->get(1)->getRowArray();
            if (!is_array($row)) {
                $row = array();
            }
        }
        $address = trim(implode(', ', array_filter(array(
            (string) ($row['address_line'] ?? ($row['address'] ?? '')),
            (string) ($row['city'] ?? ''),
            (string) ($row['state'] ?? ''),
            (string) ($row['country'] ?? ''),
        ))));
        return array(
            'name' => (string) ($row['company_name'] ?? ($row['legal_name'] ?? 'Your Company')),
            'address' => $address,
            'email' => (string) ($row['set_email'] ?? ($row['email'] ?? '')),
            'phone' => (string) ($row['set_phone'] ?? ($row['phone'] ?? '')),
            'gstin' => (string) ($row['set_gstin'] ?? ($row['gstin'] ?? '')),
            'logo' => (string) ($row['logo_path'] ?? ($row['logo_url'] ?? '')),
        );
    }

    public function parseConfig(array $template): array
    {
        $decoded = array();
        if (!empty($template['config_json'])) {
            $json = json_decode((string) $template['config_json'], true);
            $decoded = is_array($json) ? $json : array();
        }
        if (empty($decoded['header']) && !empty($template['header_json'])) {
            $header = json_decode((string) $template['header_json'], true);
            if (is_array($header)) {
                $decoded['header'] = $header;
            }
        }
        $decoded['voucher_type'] = (string) ($template['voucher_type'] ?? ($decoded['voucher_type'] ?? 'sales'));
        $decoded['orientation'] = (string) ($template['orientation'] ?? ($decoded['orientation'] ?? 'portrait'));
        return $this->normalizeConfig($decoded);
    }

    public function normalizeConfig(array $payload): array
    {
        $theme = strtolower(trim((string) ($payload['theme'] ?? ($payload['config']['theme'] ?? 'gst1'))));
        $catalog = array();
        foreach ($this->themeCatalog() as $item) {
            $catalog[$item['key']] = $item;
        }
        if (!isset($catalog[$theme])) {
            $theme = 'gst1';
        }
        $meta = $catalog[$theme];
        $printer = strtolower(trim((string) ($payload['printer'] ?? $meta['printer'])));
        if (!in_array($printer, array('regular', 'thermal'), true)) {
            $printer = $meta['printer'];
        }
        $orientation = strtolower(trim((string) ($payload['orientation'] ?? $meta['orientation'])));
        if (!in_array($orientation, array('portrait', 'landscape'), true)) {
            $orientation = $meta['orientation'];
        }
        $headerIn = isset($payload['header']) && is_array($payload['header']) ? $payload['header'] : (isset($payload['config']['header']) && is_array($payload['config']['header']) ? $payload['config']['header'] : array());
        $header = array(
            'company_name' => $this->flag($headerIn, 'company_name', true),
            'logo' => $this->flag($headerIn, 'logo', true),
            'address' => $this->flag($headerIn, 'address', true),
            'email' => $this->flag($headerIn, 'email', true),
            'phone' => $this->flag($headerIn, 'phone', true),
            'gstin' => $this->flag($headerIn, 'gstin', true),
            'repeat_header' => $this->flag($headerIn, 'repeat_header', true),
        );
        $accent = trim((string) ($payload['accent'] ?? ($payload['config']['accent'] ?? $meta['accent'])));
        if (!preg_match('/^#[0-9a-fA-F]{3,8}$/', $accent)) {
            $accent = $meta['accent'];
        }
        $companyIn = isset($payload['company']) && is_array($payload['company'])
            ? $payload['company']
            : (isset($payload['config']['company']) && is_array($payload['config']['company']) ? $payload['config']['company'] : array());
        $titleColor = trim((string) ($payload['title_color'] ?? ($payload['config']['title_color'] ?? '#c026d3')));
        if (!preg_match('/^#[0-9a-fA-F]{3,8}$/', $titleColor)) {
            $titleColor = '#c026d3';
        }
        return array(
            'theme' => $theme,
            'printer' => $printer,
            'orientation' => $orientation,
            'accent' => $accent,
            'header' => $header,
            'title_color' => $titleColor,
            'default_printer' => $this->flag($payload, 'default_printer', true),
            'company' => array(
                'name' => trim((string) ($companyIn['name'] ?? '')),
                'address' => trim((string) ($companyIn['address'] ?? '')),
                'email' => trim((string) ($companyIn['email'] ?? '')),
                'phone' => trim((string) ($companyIn['phone'] ?? '')),
                'gstin' => trim((string) ($companyIn['gstin'] ?? '')),
            ),
        );
    }

    protected function flag(array $header, $key, $default): bool
    {
        if (!array_key_exists($key, $header)) {
            return $default;
        }
        $value = $header[$key];
        if (is_bool($value)) {
            return $value;
        }
        $value = strtolower(trim((string) $value));
        if ($value === '' || $value === '0' || $value === 'false' || $value === 'off' || $value === 'no') {
            return false;
        }
        return true;
    }

    protected function themeLabel($key): string
    {
        foreach ($this->themeCatalog() as $item) {
            if ($item['key'] === $key) {
                return $item['name'];
            }
        }
        return 'GST Theme 1';
    }

    protected function sampleVoucher($type): array
    {
        $type = strtolower(trim((string) $type));
        if ($type === '') {
            $type = 'sales';
        }
        $items = array(
            array('item_name' => 'ITEM 1', 'hsn' => '1234', 'quantity' => '1+1', 'unit_rate' => 10, 'discount' => 0.10, 'gst' => 0.50, 'line_amount' => 10.40),
            array('item_name' => 'ITEM 2', 'hsn' => '6325', 'quantity' => 1, 'unit_rate' => 30, 'discount' => 0, 'gst' => 5.40, 'line_amount' => 35.40),
        );
        return array(
            'voucher_type' => $type,
            'voucher_no' => $type === 'sales' ? 'Inv. 101' : 'PV-0021',
            'voucher_date' => date('d-m-Y'),
            'voucher_time' => date('H:i A'),
            'due_date' => date('d-m-Y', strtotime('+15 days')),
            'party_name' => $type === 'sales' ? 'Classic Enterprises' : 'ABC Traders',
            'billing_address' => 'Plot No. 1, Shop No. 8, Koramangala, Bangalore, 560034',
            'shipping_name' => $type === 'sales' ? 'Mehta Textiles, Marathalli Road' : 'Warehouse',
            'shipping_address' => 'Bangalore, Karnataka, 560034',
            'contact_no' => '8888888888',
            'reference_no' => 'UTR-92834',
            'narration' => $type === 'sales' ? 'Thanks for doing business with us!' : 'Part payment against invoice PI-0048',
            'amount_in_words' => 'Forty Two Rupees and Thirty Two Paise only',
            'amount' => 45.80,
            'total_debit' => 45.80,
            'total_credit' => 45.80,
            'status' => 'posted',
            'item_lines' => $items,
            'lines' => array(
                array('account_name' => 'Sales Accounts', 'debit' => 0, 'credit' => 40),
                array('account_name' => 'Output CGST', 'debit' => 0, 'credit' => 2.95),
                array('account_name' => 'Output SGST', 'debit' => 0, 'credit' => 2.95),
                array('account_name' => 'Sundry Debtors / Classic Enterprises', 'debit' => 45.80, 'credit' => 0),
            ),
        );
    }

    protected function buildHtml(array $company, array $voucher, array $template, $watermark): string
    {
        $config = $this->parseConfig($template);
        $theme = $config['theme'];
        $accent = htmlspecialchars($config['accent'], ENT_QUOTES, 'UTF-8');
        $titleColor = htmlspecialchars($config['title_color'], ENT_QUOTES, 'UTF-8');
        $typeRaw = strtolower((string) ($voucher['voucher_type'] ?? 'sales'));
        $title = $typeRaw === 'sales' ? 'Sale' : ucwords(str_replace('_', ' ', $typeRaw));
        $header = $config['header'];
        $h = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
        $companyName = $h($company['name'] ?? 'Company');
        $phone = $h($company['phone'] ?? '');
        $email = $h($company['email'] ?? '');
        $address = $h($company['address'] ?? '');
        $gstin = $h($company['gstin'] ?? '');
        $logo = trim((string) ($company['logo'] ?? ''));
        $no = $h($voucher['voucher_no'] ?? '');
        $date = $h($voucher['voucher_date'] ?? '');
        $party = $h($voucher['party_name'] ?? '');
        $billAddr = $h($voucher['billing_address'] ?? ($voucher['party_address'] ?? ''));
        $shipName = $h($voucher['shipping_name'] ?? ($voucher['party_name'] ?? ''));
        $shipAddr = $h($voucher['shipping_address'] ?? '');
        $contact = $h($voucher['contact_no'] ?? ($voucher['party_phone'] ?? ''));
        $time = $h($voucher['voucher_time'] ?? '');
        $due = $h($voucher['due_date'] ?? '');
        $words = $h($voucher['amount_in_words'] ?? '');
        $narration = $h($voucher['narration'] ?? '');
        $ref = $h($voucher['reference_no'] ?? '');
        $amount = number_format((float) ($voucher['amount'] ?? $voucher['total_debit'] ?? 0), 2);
        $wm = $watermark !== '' ? '<div class="wm">' . $h($watermark) . '</div>' : '';
        $tplName = $h($template['template_name'] ?? $this->themeLabel($theme));
        $version = (int) ($template['version'] ?? 1);
        $isThermal = $config['printer'] === 'thermal' || $theme === 'thermal';
        $isLandscape = $config['orientation'] === 'landscape';
        $isGst = strpos($theme, 'gst') === 0;
        $headBg = $isGst ? $accent : '#f8fafc';
        $headColor = $isGst ? '#fff' : '#111';

        $brand = '';
        if (!empty($header['company_name'])) {
            $brand .= '<div class="co-name">' . $companyName . '</div>';
        }
        if (!empty($header['phone']) && $phone !== '') {
            $brand .= '<div class="co-meta">Ph. no.: ' . $phone . '</div>';
        }
        if (!empty($header['email']) && $email !== '') {
            $brand .= '<div class="co-meta">' . $email . '</div>';
        }
        if (!empty($header['address']) && $address !== '') {
            $brand .= '<div class="co-meta">' . nl2br($address) . '</div>';
        }
        if (!empty($header['gstin']) && $gstin !== '') {
            $brand .= '<div class="co-meta">GSTIN: ' . $gstin . '</div>';
        }
        $logoHtml = (!empty($header['logo']) && $logo !== '')
            ? '<img class="logo" src="' . $h($logo) . '" alt="">'
            : (!empty($header['logo']) ? '<div class="logo-ph">Image</div>' : '');

        $itemRows = '';
        $itemLines = (array) ($voucher['item_lines'] ?? array());
        if (!empty($itemLines) && in_array($typeRaw, array('sales', 'purchase', 'debit_note', 'credit_note'), true)) {
            $n = 1;
            foreach ($itemLines as $item) {
                $itemRows .= '<tr><td>' . $n . '</td><td>' . $h($item['item_name'] ?? '') . '</td><td>' . $h($item['hsn'] ?? ($item['item_code'] ?? '')) . '</td><td class="num">' . $h($item['quantity'] ?? 1) . '</td><td class="num">' . number_format((float) ($item['unit_rate'] ?? 0), 2) . '</td><td class="num">' . number_format((float) ($item['discount'] ?? 0), 2) . '</td><td class="num">' . number_format((float) ($item['gst'] ?? ($item['tax_amount'] ?? 0)), 2) . '</td><td class="num">' . number_format((float) ($item['line_amount'] ?? 0), 2) . '</td></tr>';
                $n++;
            }
        }
        $accountRows = '';
        foreach ((array) ($voucher['lines'] ?? array()) as $line) {
            $accountRows .= '<tr><td>' . $h($line['account_name'] ?? '') . '</td><td class="num">' . number_format((float) ($line['debit'] ?? 0), 2) . '</td><td class="num">' . number_format((float) ($line['credit'] ?? 0), 2) . '</td></tr>';
        }

        $bodyTable = $itemRows !== ''
            ? '<table class="items"><thead><tr><th>#</th><th>Item name</th><th>HSC/SAC</th><th>Quantity</th><th>Price/unit</th><th>Discount</th><th>GST</th><th>Amount</th></tr></thead><tbody>' . $itemRows . '</tbody></table>'
            : '<table class="items"><thead><tr><th>Account</th><th>Debit</th><th>Credit</th></tr></thead><tbody>' . $accountRows . '</tbody></table>';

        $pageWidth = $isThermal ? '280px' : ($isLandscape ? '900px' : '720px');
        $align = $theme === 'classic' ? 'center' : 'left';

        return '<!doctype html><html><head><meta charset="utf-8"><title>' . $h($title) . ' ' . $no . '</title>
<style>
@page{size:' . ($isThermal ? '80mm auto' : ($isLandscape ? 'A4 landscape' : 'A4')) . ';margin:' . ($isThermal ? '6mm' : '10mm') . ';}
body{font-family:' . ($theme === 'classic' ? 'Georgia,serif' : 'Inter,Arial,sans-serif') . ';margin:0;color:#111;background:#fff;}
.doc{width:' . $pageWidth . ';max-width:100%;margin:0 auto;padding:' . ($isThermal ? '8px' : '18px 22px') . ';position:relative;}
.wm{position:absolute;top:38%;left:8%;font-size:64px;color:rgba(180,0,0,.16);transform:rotate(-22deg);font-weight:700;letter-spacing:.1em;pointer-events:none}
.top{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;text-align:' . $align . ';}
.co-name{font-size:' . ($isThermal ? '15px' : '22px') . ';font-weight:800;letter-spacing:.02em;}
.co-meta{font-size:11px;color:#4b5563;line-height:1.45;}
.logo,.logo-ph{width:64px;height:48px;border:1px dashed #d1d5db;display:flex;align-items:center;justify-content:center;color:#9ca3af;font-size:11px;object-fit:contain;}
.title{text-align:center;color:' . $titleColor . ';font-size:' . ($isThermal ? '16px' : '28px') . ';margin:10px 0 16px;font-weight:600;}
.meta{display:grid;grid-template-columns:' . ($isThermal ? '1fr' : '1.2fr 1.4fr .9fr') . ';gap:12px;font-size:12px;margin-bottom:12px;}
.meta b{display:block;margin-bottom:4px;}
.items{width:100%;border-collapse:collapse;font-size:12px;}
.items th{background:' . $headBg . ';color:' . $headColor . ';padding:8px 6px;text-align:left;font-weight:700;}
.items td{border-bottom:1px solid #ececec;padding:8px 6px;}
.num{text-align:right;white-space:nowrap;}
.totals{margin-top:8px;display:flex;justify-content:flex-end;}
.totals table{font-size:12px;min-width:220px;}
.totals td{padding:3px 0 3px 12px;}
.sign{display:flex;justify-content:space-between;margin-top:36px;font-size:11px;color:#4b5563;}
.foot{margin-top:14px;font-size:10px;color:#6b7280;}
.bottom{display:flex;justify-content:space-between;gap:16px;margin-top:12px;align-items:flex-start;}
.words{font-size:12px;max-width:55%;}
.words b{display:block;margin:8px 0 4px;}
</style></head><body>' . $wm . '<div class="doc">
<div class="top"><div>' . $brand . '</div>' . $logoHtml . '</div>
<div class="title">' . $h($title) . '</div>
<div class="meta">
  <div><b>Bill To</b>' . $party . '<div class="co-meta">' . ($billAddr !== '' ? $billAddr : 'Billing address') . '</div>' . ($contact !== '' ? '<div class="co-meta">Contact No: ' . $contact . '</div>' : '') . '</div>
  <div><b>Shipping To</b>' . $shipName . '<div class="co-meta">' . $shipAddr . '</div></div>
  <div><b>Invoice Details</b>Invoice No: ' . $no . '<br>Date: ' . $date . ($time !== '' ? '<br>Time: ' . $time : '') . ($due !== '' ? '<br>Due Date: ' . $due : '') . ($ref !== '' ? '<br>Ref: ' . $ref : '') . '</div>
</div>
' . $bodyTable . '
<div class="bottom">
  <div class="words">' . ($words !== '' ? '<b>INVOICE AMOUNT IN WORDS</b>' . $words : '') . ($narration !== '' ? '<b>TERMS AND CONDITIONS</b>' . $narration : '') . '</div>
  <div class="totals"><table>
<tr><td>Sub Total</td><td class="num">₹ ' . $amount . '</td></tr>
<tr><td>Discount</td><td class="num">₹ 0.00</td></tr>
<tr><td><b>Total</b></td><td class="num"><b>₹ ' . $amount . '</b></td></tr>
</table></div>
</div>
<div class="sign"><span>Prepared By</span><span>Approved By</span><span>Authorized</span></div>
<div class="foot">Printed using ' . $tplName . ' v' . $version . '</div>
</div></body></html>';
    }
}
