<?php

namespace App\Services\Sales;

use App\Services\Crm\CrmLeadDuplicateService;

/**
 * Module bulk import. Reuses each module's create() and duplicate rules.
 */
class SalesImportService
{
    /** @var SalesAccessService */
    protected $access;

    public function __construct()
    {
        $this->access = new SalesAccessService();
    }

    public function modules(): array
    {
        return array(
            'inquiries' => array(
                'label' => 'Inquiries',
                'permission' => 'leads.create',
                'origin' => 'sales',
                'fields' => array(
                    'name' => 'Name / contact',
                    'phone' => 'Phone',
                    'email' => 'Email',
                    'requirement' => 'Requirement',
                    'source' => 'Source',
                    'company' => 'Company',
                    'product' => 'Product',
                    'qty' => 'Quantity',
                    'budget' => 'Budget',
                    'territory' => 'Territory',
                ),
                'template' => array('name', 'phone', 'email', 'requirement', 'source', 'company', 'product', 'qty', 'budget', 'territory'),
                'aliases' => array(
                    'name' => array('name', 'contact', 'contact_name', 'contact person', 'customer_name'),
                    'phone' => array('phone', 'mobile', 'mobile no', 'mobile_no', 'mobile number', 'contact_phone'),
                    'email' => array('email', 'e-mail', 'email_id'),
                    'requirement' => array('requirement', 'need', 'remarks', 'product_interest', 'enquiry'),
                    'source' => array('source', 'lead_source'),
                    'company' => array('company', 'company_name', 'account', 'buyer', 'customer_name'),
                    'product' => array('product', 'product_name', 'sku'),
                    'qty' => array('qty', 'quantity'),
                    'budget' => array('budget', 'estimated_value', 'value'),
                    'territory' => array('territory', 'region'),
                ),
            ),
            'leads' => array(
                'label' => 'CRM Leads',
                'permission' => 'leads.create',
                'origin' => 'crm',
                'fields' => array(
                    'name' => 'Name / contact',
                    'company' => 'Company',
                    'phone' => 'Phone',
                    'email' => 'Email',
                    'source' => 'Source',
                    'product' => 'Product',
                    'campaign' => 'Campaign',
                    'territory' => 'Territory',
                ),
                'template' => array('name', 'company', 'phone', 'email', 'source', 'product', 'campaign', 'territory'),
                'aliases' => array(
                    'name' => array('name', 'contact', 'contact_name'),
                    'company' => array('company', 'company_name', 'account'),
                    'phone' => array('phone', 'mobile', 'mobile no', 'mobile_no'),
                    'email' => array('email', 'e-mail'),
                    'source' => array('source'),
                    'product' => array('product', 'product_interest', 'requirement'),
                    'campaign' => array('campaign', 'utm_campaign'),
                    'territory' => array('territory', 'region'),
                ),
            ),
            'opportunities' => array(
                'label' => 'Opportunities / Deals',
                'permission' => 'opportunities.create',
                'origin' => 'sales',
                'fields' => array(
                    'name' => 'Deal name',
                    'company' => 'Company / buyer',
                    'contact' => 'Contact',
                    'email' => 'Email',
                    'phone' => 'Phone',
                    'product' => 'Product',
                    'amount' => 'Amount',
                    'stage' => 'Stage',
                    'close' => 'Close date',
                    'source' => 'Source',
                    'type' => 'Sales type',
                ),
                'template' => array('name', 'company', 'contact', 'email', 'phone', 'product', 'amount', 'stage', 'close', 'source', 'type'),
                'aliases' => array(
                    'name' => array('name', 'deal', 'opportunity', 'title'),
                    'company' => array('company', 'buyer', 'account', 'customer', 'company_name'),
                    'contact' => array('contact', 'contact_name', 'name'),
                    'email' => array('email'),
                    'phone' => array('phone', 'mobile', 'mobile no'),
                    'product' => array('product', 'product_name'),
                    'amount' => array('amount', 'value', 'expected_revenue'),
                    'stage' => array('stage', 'status'),
                    'close' => array('close', 'close_date', 'expected_close_date'),
                    'source' => array('source'),
                    'type' => array('type', 'sales_type'),
                ),
            ),
            'customers' => array(
                'label' => 'Customers',
                'permission' => 'customers.create',
                'origin' => 'sales',
                'fields' => array(
                    'customer_name' => 'Customer name',
                    'email' => 'Email',
                    'phone' => 'Phone',
                    'company' => 'Company',
                    'billing_address' => 'Billing address',
                    'gst' => 'GSTIN',
                    'territory' => 'Territory',
                    'city' => 'City',
                ),
                'template' => array('customer_name', 'email', 'phone', 'company', 'billing_address', 'gst', 'territory', 'city'),
                'aliases' => array(
                    'customer_name' => array('customer_name', 'name', 'account', 'account_name'),
                    'email' => array('email'),
                    'phone' => array('phone', 'mobile', 'mobile no', 'mobile_no'),
                    'company' => array('company', 'company_name'),
                    'billing_address' => array('billing_address', 'address', 'address_line1'),
                    'gst' => array('gst', 'gstin', 'tax_id'),
                    'territory' => array('territory', 'region'),
                    'city' => array('city'),
                ),
            ),
            'products' => array(
                'label' => 'Products',
                'permission' => 'products.import',
                'origin' => 'sales',
                'fields' => array(
                    'sku' => 'SKU',
                    'product_name' => 'Product name',
                    'price' => 'Price',
                    'tax' => 'Tax %',
                    'category' => 'Category',
                    'unit' => 'Unit',
                    'description' => 'Description',
                ),
                'template' => array('sku', 'product_name', 'price', 'tax', 'category', 'unit', 'description'),
                'aliases' => array(
                    'sku' => array('sku', 'code', 'product_code'),
                    'product_name' => array('product_name', 'name', 'product'),
                    'price' => array('price', 'list_price', 'selling_price'),
                    'tax' => array('tax', 'tax_rate', 'gst'),
                    'category' => array('category'),
                    'unit' => array('unit', 'uom'),
                    'description' => array('description', 'desc'),
                ),
            ),
        );
    }

    public function spec(string $module): array
    {
        $all = $this->modules();
        $key = $this->normalizeModule($module);
        if (!isset($all[$key])) {
            throw new \InvalidArgumentException('Import is not available for this module.');
        }
        return $all[$key] + array('module' => $key);
    }

    public function assertCanImport(array $context, string $module): void
    {
        $spec = $this->spec($module);
        if (!empty($context['is_admin']) || $this->access->can($context, 'sales.*') || $this->access->can($context, 'settings.manage')) {
            return;
        }
        if ($spec['module'] === 'products') {
            throw new \RuntimeException('You cannot import products.', 403);
        }
        $this->access->assertCan($context, $spec['permission']);
    }

    public function templateCsv(array $context, string $module): string
    {
        $this->assertCanImport($context, $module);
        $spec = $this->spec($module);
        $headers = $spec['template'];
        $line = array();
        foreach ($headers as $h) {
            $line[] = $this->csvCell($h);
        }
        return implode(',', $line) . "\r\n";
    }

    /**
     * @return array{module:string,headers:array,fields:array,mapping:array,preview:array,summary:array,errors:array}
     */
    public function preview(array $context, array $payload): array
    {
        return $this->run($context, $payload, false);
    }

    public function commit(array $context, array $payload): array
    {
        return $this->run($context, $payload, true);
    }

    protected function run(array $context, array $payload, bool $commit): array
    {
        $module = $this->normalizeModule((string) ($payload['module'] ?? ''));
        $this->assertCanImport($context, $module);
        $spec = $this->spec($module);
        $parsed = $this->rowsFromPayload($payload);
        $headers = $parsed['headers'];
        $rows = $parsed['rows'];
        if (count($rows) > 500) {
            throw new \InvalidArgumentException('Import is limited to 500 rows at a time.');
        }
        $mapping = $this->resolveMapping($spec, $headers, is_array($payload['mapping'] ?? null) ? $payload['mapping'] : array());
        // Authorized create destination for All Branches — not an Excel ownership column.
        $importDestination = $this->resolveImportDestination($context, $payload);
        $preview = array();
        $errors = array();
        $imported = 0;
        $valid = 0;
        $duplicates = 0;
        $skipped = 0;
        $created = array();
        foreach ($rows as $idx => $raw) {
            $lineNo = $idx + 2;
            $mapped = $this->applyMapping($raw, $mapping);
            $rowPreview = array(
                'line' => $lineNo,
                'values' => $mapped,
            );
            try {
                $this->validateRow($spec, $mapped);
                $dup = $this->duplicateResult($context, $spec, $mapped);
                if (!empty($dup['skip'])) {
                    $duplicates++;
                    $skipped++;
                    $rowPreview['status'] = 'duplicate';
                    $rowPreview['message'] = $dup['message'];
                    $errors[] = array('line' => $lineNo, 'status' => 'duplicate', 'message' => $dup['message'], 'values' => $mapped);
                    if (count($preview) < 25) {
                        $preview[] = $rowPreview;
                    }
                    continue;
                }
                $createPayload = $this->ownershipPayloadForRow($context, $spec, $mapped, $importDestination, $raw);
                // Dry-run ownership for All Branches / destination before counting valid.
                $this->assertImportOwnership($context, $spec, $createPayload);
                $valid++;
                $rowPreview['status'] = 'valid';
                if ($commit) {
                    $saved = $this->createRow($context, $spec, $mapped, $createPayload);
                    $imported++;
                    $rowPreview['status'] = 'imported';
                    $rowPreview['id'] = $saved['id'] ?? ($saved['sku'] ?? ($saved['code'] ?? null));
                    if (count($created) < 20) {
                        $created[] = $saved;
                    }
                }
            } catch (\InvalidArgumentException $e) {
                $skipped++;
                $rowPreview['status'] = 'error';
                $rowPreview['message'] = $e->getMessage();
                $errors[] = array('line' => $lineNo, 'status' => 'error', 'message' => $e->getMessage(), 'values' => $mapped);
            } catch (\RuntimeException $e) {
                if ((int) $e->getCode() === 403) {
                    throw $e;
                }
                $skipped++;
                $rowPreview['status'] = 'error';
                $rowPreview['message'] = $e->getMessage();
                $errors[] = array('line' => $lineNo, 'status' => 'error', 'message' => $e->getMessage(), 'values' => $mapped);
            }
            if (count($preview) < 25) {
                $preview[] = $rowPreview;
            }
        }
        $summary = array(
            'total' => count($rows),
            'valid' => $valid,
            'errors' => count(array_filter($errors, function ($e) {
                return ($e['status'] ?? '') === 'error';
            })),
            'duplicates' => $duplicates,
            'skipped' => $skipped,
            'imported' => $commit ? $imported : 0,
        );
        return array(
            'module' => $module,
            'label' => $spec['label'],
            'headers' => $headers,
            'fields' => $spec['fields'],
            'mapping' => $mapping,
            'preview' => $preview,
            'summary' => $summary,
            'errors' => $errors,
            'created' => $commit ? $created : array(),
        );
    }

    /**
     * Import-level destination only (UI / API create context). Not mapped Excel columns.
     */
    protected function resolveImportDestination(array $context, array $payload): string
    {
        $own = new SalesFactorOwnershipService();
        if (!$own->isAllBranchesLaunch($context)) {
            // Specific-branch import stamps launch branch; ignore conflicting overrides.
            return '';
        }
        return $own->destinationFromPayload($payload);
    }

    /**
     * Build ownership keys for create(); import-level destination wins over any raw row keys.
     * Conflicting import-level vs row-level destinations are rejected.
     *
     * @param array<string,mixed> $mapped
     * @param array<string,mixed> $raw
     * @return array<string,mixed>
     */
    protected function ownershipPayloadForRow(
        array $context,
        array $spec,
        array $mapped,
        string $importDestination,
        array $raw
    ): array {
        $own = new SalesFactorOwnershipService();
        $out = array();
        if (!$own->isAllBranchesLaunch($context)) {
            return $out;
        }
        if ($spec['module'] === 'products') {
            return $out;
        }
        $rowDest = $own->destinationFromPayload($raw);
        if ($rowDest === '') {
            $rowDest = $own->destinationFromPayload($mapped);
        }
        if ($importDestination !== '' && $rowDest !== '' && strcasecmp($importDestination, $rowDest) !== 0) {
            throw new \InvalidArgumentException(
                'Row destination branch conflicts with the import destination branch.'
            );
        }
        $dest = $importDestination !== '' ? $importDestination : $rowDest;
        if ($dest !== '') {
            $out['factor_branch_id'] = $dest;
            $out['destination_branch_id'] = $dest;
            $out['branch_id'] = $dest;
        }
        return $out;
    }

    /**
     * Revalidate destination through Phase 3 ownership resolver (no second stamp system).
     *
     * @param array<string,mixed> $createPayload
     */
    protected function assertImportOwnership(array $context, array $spec, array $createPayload): void
    {
        if ($spec['module'] === 'products') {
            return;
        }
        $table = 'sales_leads';
        if ($spec['module'] === 'opportunities') {
            $table = 'sales_deals';
        } elseif ($spec['module'] === 'customers') {
            $table = 'sales_accounts';
        }
        (new SalesFactorOwnershipService())->resolveForCreate($context, array(
            'table' => $table,
            'payload' => $createPayload,
            'require_branch' => true,
        ));
    }

    /**
     * @param array<string,mixed> $ownershipPayload
     */
    protected function createRow(array $context, array $spec, array $mapped, array $ownershipPayload = array()): array
    {
        $module = $spec['module'];
        if ($module === 'inquiries' || $module === 'leads') {
            $payload = array(
                'origin_module' => $spec['origin'],
                'name' => $mapped['name'] ?? '',
                'contact' => $mapped['name'] ?? '',
                'company' => $mapped['company'] ?? '',
                'phone' => $mapped['phone'] ?? '',
                'email' => $mapped['email'] ?? '',
                'product' => $mapped['product'] ?? ($mapped['requirement'] ?? ''),
                'product_interest' => $mapped['requirement'] ?? ($mapped['product'] ?? ''),
                'source' => $mapped['source'] ?? 'Import',
                'budget' => $mapped['budget'] ?? 0,
                'qty' => $mapped['qty'] ?? 1,
                'territory' => $mapped['territory'] ?? '',
                'campaign' => $mapped['campaign'] ?? '',
                'skip_duplicate_check' => true,
            );
            // Do not merge raw mapped ownership keys — only authorized create context.
            return (new SalesLeadService())->create($context, array_merge($payload, $ownershipPayload));
        }
        if ($module === 'opportunities') {
            return (new SalesOpportunityService())->create($context, array_merge(array(
                'name' => $mapped['name'] ?? '',
                'company' => $mapped['company'] ?? '',
                'customer' => $mapped['company'] ?? '',
                'contact' => $mapped['contact'] ?? '',
                'email' => $mapped['email'] ?? '',
                'phone' => $mapped['phone'] ?? '',
                'product' => $mapped['product'] ?? '',
                'amount' => $mapped['amount'] ?? 0,
                'stage' => $mapped['stage'] ?? '',
                'close' => $mapped['close'] ?? '',
                'source' => $mapped['source'] ?? 'Import',
                'type' => $mapped['type'] ?? '',
                'origin' => 'import',
            ), $ownershipPayload));
        }
        if ($module === 'customers') {
            $name = trim((string) ($mapped['customer_name'] ?? ''));
            if ($name === '') {
                $name = trim((string) ($mapped['company'] ?? ($mapped['name'] ?? '')));
            }
            return (new SalesCustomerService())->create($context, array_merge(array(
                'name' => $name,
                'email' => $mapped['email'] ?? '',
                'phone' => $mapped['phone'] ?? '',
                'gst' => $mapped['gst'] ?? '',
                'territory' => $mapped['territory'] ?? '',
                'origin_module' => 'sales',
                'address' => $mapped['billing_address'] ?? '',
                'city' => $mapped['city'] ?? '',
            ), $ownershipPayload));
        }
        if ($module === 'products') {
            return (new SalesCatalogService())->createProduct($context, array(
                'sku' => $mapped['sku'] ?? '',
                'code' => $mapped['sku'] ?? '',
                'name' => $mapped['product_name'] ?? ($mapped['name'] ?? ''),
                'price' => $mapped['price'] ?? 0,
                'list_price' => $mapped['price'] ?? 0,
                'tax' => $mapped['tax'] ?? 18,
                'tax_rate' => $mapped['tax'] ?? 18,
                'category' => $mapped['category'] ?? 'General',
                'unit' => $mapped['unit'] ?? 'Nos',
                'description' => $mapped['description'] ?? '',
            ));
        }
        throw new \InvalidArgumentException('Unknown import module.');
    }

    protected function validateRow(array $spec, array $mapped): void
    {
        $module = $spec['module'];
        if ($module === 'inquiries' || $module === 'leads') {
            $name = trim((string) ($mapped['name'] ?? ''));
            $company = trim((string) ($mapped['company'] ?? ''));
            if ($name === '' && $company === '') {
                throw new \InvalidArgumentException('Name or company is required.');
            }
            return;
        }
        if ($module === 'opportunities') {
            if (trim((string) ($mapped['name'] ?? '')) === '' || trim((string) ($mapped['company'] ?? '')) === '') {
                throw new \InvalidArgumentException('Deal name and company are required.');
            }
            return;
        }
        if ($module === 'customers') {
            $name = trim((string) ($mapped['customer_name'] ?? ($mapped['company'] ?? ($mapped['name'] ?? ''))));
            if ($name === '') {
                throw new \InvalidArgumentException('Customer name is required.');
            }
            return;
        }
        if ($module === 'products') {
            if (trim((string) ($mapped['product_name'] ?? ($mapped['name'] ?? ''))) === '') {
                throw new \InvalidArgumentException('Product name is required.');
            }
            $price = (float) ($mapped['price'] ?? 0);
            if ($price < 0) {
                throw new \InvalidArgumentException('Price is required.');
            }
        }
    }

    protected function duplicateResult(array $context, array $spec, array $mapped): array
    {
        $module = $spec['module'];
        if ($module === 'inquiries' || $module === 'leads') {
            $check = (new CrmLeadDuplicateService())->check($context, array(
                'name' => $mapped['name'] ?? '',
                'phone' => $mapped['phone'] ?? '',
                'email' => $mapped['email'] ?? '',
                'company' => $mapped['company'] ?? '',
                'company_name' => $mapped['company'] ?? '',
            ));
            $action = (string) ($check['action'] ?? 'allow');
            $skipActions = array('block', 'open_existing', 'merge', 'allow_with_reason');
            if (!empty($check['blocked']) || (!empty($check['matches']) && in_array($action, $skipActions, true))) {
                $ids = array();
                foreach ($check['matches'] as $m) {
                    $ids[] = $m['lead_no'] ?: ('#' . $m['lead_id']);
                }
                return array(
                    'skip' => true,
                    'message' => 'Duplicate (' . ($check['rule']['match_on'] ?? $action) . ')' . ($ids ? ': ' . implode(', ', array_slice($ids, 0, 3)) : ''),
                );
            }
            return array('skip' => false);
        }
        return array('skip' => false);
    }

    protected function resolveMapping(array $spec, array $headers, array $userMap): array
    {
        $out = array();
        foreach ($headers as $header) {
            $key = trim((string) $header);
            if ($key === '') {
                continue;
            }
            if (isset($userMap[$key]) && $userMap[$key] !== '') {
                $out[$key] = (string) $userMap[$key];
                continue;
            }
            $out[$key] = $this->guessField($spec, $key);
        }
        return $out;
    }

    protected function guessField(array $spec, string $header): string
    {
        $norm = $this->norm($header);
        foreach ($spec['aliases'] as $field => $aliases) {
            foreach ($aliases as $alias) {
                if ($this->norm($alias) === $norm) {
                    return $field;
                }
            }
        }
        if (isset($spec['fields'][$norm])) {
            return $norm;
        }
        return '';
    }

    protected function applyMapping(array $raw, array $mapping): array
    {
        $out = array();
        foreach ($raw as $header => $value) {
            $field = $mapping[$header] ?? '';
            if ($field === '' || $field === '_skip') {
                continue;
            }
            $out[$field] = is_scalar($value) ? trim((string) $value) : '';
        }
        return $out;
    }

    protected function rowsFromPayload(array $payload): array
    {
        if (!empty($payload['rows']) && is_array($payload['rows'])) {
            $rows = array();
            $headers = array();
            if (!empty($payload['headers']) && is_array($payload['headers'])) {
                $headers = array_map('strval', $payload['headers']);
            }
            foreach ($payload['rows'] as $row) {
                if (!is_array($row)) {
                    continue;
                }
                if (!$headers) {
                    $headers = array_map('strval', array_keys($row));
                }
                $rows[] = $row;
            }
            return array('headers' => $headers, 'rows' => $rows);
        }
        $text = (string) ($payload['csv'] ?? $payload['text'] ?? '');
        $filename = (string) ($payload['filename'] ?? 'import.csv');
        if ($text === '' && !empty($payload['file_path'])) {
            $text = (string) file_get_contents((string) $payload['file_path']);
            $filename = (string) ($payload['file_name'] ?? $filename);
        }
        if ($text === '') {
            throw new \InvalidArgumentException('Upload a CSV or Excel file first.');
        }
        if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'xlsx' || substr($text, 0, 2) === 'PK') {
            throw new \InvalidArgumentException('Save the Excel file as CSV and upload again, or paste CSV text.');
        }
        return $this->parseCsv($text);
    }

    public function parseUploadedFile(string $tmpPath, string $clientName): array
    {
        $ext = strtolower(pathinfo($clientName, PATHINFO_EXTENSION));
        if ($ext === 'xlsx') {
            return $this->parseXlsx($tmpPath);
        }
        $text = (string) file_get_contents($tmpPath);
        return $this->parseCsv($text);
    }

    public function parseCsv(string $text): array
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $text);
        rewind($fh);
        $rows = array();
        while (($line = fgetcsv($fh)) !== false) {
            $empty = true;
            foreach ($line as $cell) {
                if (trim((string) $cell) !== '') {
                    $empty = false;
                    break;
                }
            }
            if (!$empty) {
                $rows[] = $line;
            }
        }
        fclose($fh);
        if (!$rows) {
            return array('headers' => array(), 'rows' => array());
        }
        $headers = array();
        foreach ($rows[0] as $h) {
            $headers[] = trim((string) $h);
        }
        $out = array();
        for ($i = 1; $i < count($rows); $i++) {
            $obj = array();
            foreach ($headers as $idx => $h) {
                if ($h === '') {
                    continue;
                }
                $obj[$h] = isset($rows[$i][$idx]) ? trim((string) $rows[$i][$idx]) : '';
            }
            $out[] = $obj;
        }
        return array('headers' => $headers, 'rows' => $out);
    }

    protected function parseXlsx(string $path): array
    {
        if (!class_exists('ZipArchive')) {
            throw new \InvalidArgumentException('Excel import needs ZipArchive. Save as CSV and try again.');
        }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \InvalidArgumentException('Unable to read the Excel file. Save as CSV and try again.');
        }
        $shared = array();
        $ss = $zip->getFromName('xl/sharedStrings.xml');
        if (is_string($ss) && $ss !== '' && preg_match_all('/<t[^>]*>([^<]*)<\/t>/', $ss, $m)) {
            foreach ($m[1] as $t) {
                $shared[] = html_entity_decode($t, ENT_QUOTES | ENT_XML1, 'UTF-8');
            }
        }
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if (!is_string($sheet) || $sheet === '') {
            throw new \InvalidArgumentException('Excel sheet is empty. Save as CSV and try again.');
        }
        $grid = array();
        if (preg_match_all('/<row[^>]*>(.*?)<\/row>/s', $sheet, $rowMatches)) {
            foreach ($rowMatches[1] as $rowXml) {
                $cells = array();
                if (preg_match_all('/<c([^>]*)>(.*?)<\/c>/s', $rowXml, $cm, PREG_SET_ORDER)) {
                    foreach ($cm as $c) {
                        $attrs = $c[1];
                        $inner = $c[2];
                        $col = 0;
                        if (preg_match('/r="([A-Z]+)\d+"/', $attrs, $rm)) {
                            $col = $this->xlsxCol($rm[1]);
                        }
                        $isShared = strpos($attrs, 't="s"') !== false;
                        $val = '';
                        if (preg_match('/<v>([^<]*)<\/v>/', $inner, $vm)) {
                            $val = $vm[1];
                            if ($isShared && isset($shared[(int) $val])) {
                                $val = $shared[(int) $val];
                            }
                        } elseif (preg_match('/<t[^>]*>([^<]*)<\/t>/', $inner, $tm)) {
                            $val = html_entity_decode($tm[1], ENT_QUOTES | ENT_XML1, 'UTF-8');
                        }
                        $cells[$col] = $val;
                    }
                }
                if ($cells) {
                    $max = max(array_keys($cells));
                    $line = array();
                    for ($i = 0; $i <= $max; $i++) {
                        $line[] = isset($cells[$i]) ? (string) $cells[$i] : '';
                    }
                    $grid[] = $line;
                }
            }
        }
        if (!$grid) {
            return array('headers' => array(), 'rows' => array());
        }
        $headers = array();
        foreach ($grid[0] as $h) {
            $headers[] = trim((string) $h);
        }
        $out = array();
        for ($i = 1; $i < count($grid); $i++) {
            $obj = array();
            foreach ($headers as $idx => $h) {
                if ($h === '') {
                    continue;
                }
                $obj[$h] = isset($grid[$i][$idx]) ? trim((string) $grid[$i][$idx]) : '';
            }
            $out[] = $obj;
        }
        return array('headers' => $headers, 'rows' => $out);
    }

    protected function xlsxCol(string $letters): int
    {
        $n = 0;
        $letters = strtoupper($letters);
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $n = $n * 26 + (ord($letters[$i]) - 64);
        }
        return max(0, $n - 1);
    }

    protected function normalizeModule(string $module): string
    {
        $module = strtolower(trim($module));
        if ($module === 'deals' || $module === 'pipeline' || $module === 'opportunities') {
            return 'opportunities';
        }
        if ($module === 'inquiry' || $module === 'inquiries') {
            return 'inquiries';
        }
        if ($module === 'lead' || $module === 'crm-leads' || $module === 'leads') {
            return 'leads';
        }
        if ($module === 'customer' || $module === 'accounts' || $module === 'customers') {
            return 'customers';
        }
        if ($module === 'product' || $module === 'catalog' || $module === 'products') {
            return 'products';
        }
        return $module;
    }

    protected function norm(string $s): string
    {
        $s = strtolower(trim($s));
        $s = preg_replace('/[^a-z0-9]+/', '_', $s);
        return trim((string) $s, '_');
    }

    protected function csvCell(string $v): string
    {
        if (strpbrk($v, ",\"\n\r") !== false) {
            return '"' . str_replace('"', '""', $v) . '"';
        }
        return $v;
    }

    public function errorCsv(array $errors): string
    {
        $lines = array($this->csvCell('line') . ',' . $this->csvCell('status') . ',' . $this->csvCell('message'));
        foreach ($errors as $e) {
            $lines[] = $this->csvCell((string) ($e['line'] ?? '')) . ','
                . $this->csvCell((string) ($e['status'] ?? '')) . ','
                . $this->csvCell((string) ($e['message'] ?? ''));
        }
        return implode("\r\n", $lines) . "\r\n";
    }
}
