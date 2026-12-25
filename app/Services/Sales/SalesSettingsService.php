<?php

namespace App\Services\Sales;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Sales\SalesBaseModel;

/**
 * Company/brand Sales configuration. Authority is the database, not the browser.
 * Resolve order: Sales Type override → company default → system default.
 */
class SalesSettingsService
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
            (new SalesCrmSchemaInstaller())->ensureSalesSettingsSchema();
        } catch (\Throwable $e) {
        }
    }

    public function defaults(): array
    {
        return array(
            'enabledTypes' => array(),
            'customTypes' => array(),
            'pipelines' => array(),
            'opportunity' => array(
                'requireProduct' => true,
                'requireCloseDate' => true,
                'requireSource' => false,
                'defaultProb' => 20,
                'autoCreateCustomerOnWon' => true,
                'allowLostReopen' => true,
                'staleDays' => 14,
            ),
            'numbering' => array(
                'inquiry' => array('prefix' => 'INQ', 'year' => true, 'digits' => 4),
                'opportunity' => array('prefix' => 'OPP', 'year' => true, 'digits' => 4),
                'quote' => array('prefix' => 'QT', 'year' => true, 'digits' => 4),
                'order' => array('prefix' => 'SO', 'year' => true, 'digits' => 3),
                'invoice' => array('prefix' => 'INV', 'year' => true, 'digits' => 5),
                'payment' => array('prefix' => 'PAY', 'year' => true, 'digits' => 4),
                'return' => array('prefix' => 'CN', 'year' => true, 'digits' => 4),
            ),
            'taxes' => array(
                array('name' => 'GST 18%', 'rate' => 18, 'enabled' => true),
                array('name' => 'GST 12%', 'rate' => 12, 'enabled' => true),
                array('name' => 'GST 5%', 'rate' => 5, 'enabled' => true),
            ),
            'currencies' => array('INR'),
            'baseCurrency' => 'INR',
            'priceBooks' => array(),
            'discounts' => array(
                'maxWithoutApproval' => 10,
                'maxWithApproval' => 25,
                'stackable' => false,
                'rules' => array(),
            ),
            'approvals' => array(
                'quoteDiscountAbove' => 10,
                'orderValueAbove' => 500000,
                'requireManager' => true,
                'autoEscalateHours' => 24,
                'rules' => array(),
            ),
            'paymentTerms' => array('Immediate', 'Net 15', 'Net 30', 'Net 45'),
            'deliveryTerms' => array('Ex-works', 'FOR destination', 'Standard 7–10 days'),
            'territories' => array('West', 'North', 'South', 'East', 'Central', 'Export'),
            'teams' => array('Team A', 'Team B', 'Enterprise', 'Support'),
            'targets' => array(),
            'notify' => array(
                'emailQuoteSent' => true,
                'emailQuoteAccepted' => true,
                'emailOrderConfirmed' => true,
                'emailPaymentReceived' => true,
                'bellApprovals' => true,
                'bellOverdueActivities' => true,
                'dailyDigest' => false,
            ),
            'fieldTracking' => $this->normalizeFieldTracking(array()),
            'rules' => array(),
        );
    }

    public function getBundle(array $context): array
    {
        $this->access->assertModule($context, 'sales');
        $bundle = $this->defaults();
        foreach (array(
            'opportunity', 'numbering', 'taxes', 'discounts', 'approvals', 'terms',
            'org', 'targets', 'notify', 'price', 'rules', 'types', 'fieldTracking',
        ) as $section) {
            $saved = $this->getSection($context, $section, 0);
            if (!$saved) {
                continue;
            }
            if ($section === 'taxes') {
                if (!empty($saved['taxes'])) {
                    $bundle['taxes'] = $saved['taxes'];
                }
                if (!empty($saved['currencies'])) {
                    $bundle['currencies'] = $saved['currencies'];
                }
                if (!empty($saved['baseCurrency'])) {
                    $bundle['baseCurrency'] = $saved['baseCurrency'];
                }
            } elseif ($section === 'terms') {
                if (!empty($saved['paymentTerms'])) {
                    $bundle['paymentTerms'] = $saved['paymentTerms'];
                }
                if (!empty($saved['deliveryTerms'])) {
                    $bundle['deliveryTerms'] = $saved['deliveryTerms'];
                }
            } elseif ($section === 'org') {
                if (!empty($saved['territories'])) {
                    $bundle['territories'] = $saved['territories'];
                }
                if (!empty($saved['teams'])) {
                    $bundle['teams'] = $saved['teams'];
                }
            } elseif ($section === 'price') {
                if (!empty($saved['priceBooks'])) {
                    $bundle['priceBooks'] = $saved['priceBooks'];
                }
            } elseif ($section === 'types') {
                if (!empty($saved['enabledTypes'])) {
                    $bundle['enabledTypes'] = $saved['enabledTypes'];
                }
                if (!empty($saved['customTypes'])) {
                    $bundle['customTypes'] = $saved['customTypes'];
                }
            } elseif ($section === 'fieldTracking') {
                $bundle['fieldTracking'] = $this->normalizeFieldTracking($saved);
            } else {
                $bundle[$section] = $saved;
            }
        }

        $fromDb = $this->typesAndPipelinesFromDb($context);
        if ($fromDb['enabledTypes']) {
            $bundle['enabledTypes'] = $fromDb['enabledTypes'];
        }
        if ($fromDb['customTypes']) {
            $bundle['customTypes'] = $fromDb['customTypes'];
        }
        if ($fromDb['pipelines']) {
            $bundle['pipelines'] = $fromDb['pipelines'];
        }
        $bundle['typeRecords'] = $fromDb['records'];
        $bundle['defaultType'] = $this->defaultTypeName($bundle);
        $bundle['can_manage'] = $this->canManage($context);
        return $bundle;
    }

    public function save(array $context, array $payload): array
    {
        if (!$this->canManage($context)) {
            throw new \RuntimeException('Only administrators can change Sales settings.', 403);
        }
        $tab = trim((string) ($payload['tab'] ?? $payload['section'] ?? ''));
        $cfg = isset($payload['settings']) && is_array($payload['settings']) ? $payload['settings'] : $payload;
        if ($tab === '') {
            throw new \InvalidArgumentException('Settings tab is required.');
        }
        if ($tab === 'types') {
            $this->saveTypes($context, $cfg);
        } elseif ($tab === 'pipeline') {
            $this->savePipeline($context, $cfg);
        } elseif ($tab === 'opportunity') {
            $this->putSection($context, 'opportunity', (array) ($cfg['opportunity'] ?? array()));
        } elseif ($tab === 'numbering') {
            $this->putSection($context, 'numbering', (array) ($cfg['numbering'] ?? array()));
            $this->syncSequencePrefixes($context, (array) ($cfg['numbering'] ?? array()));
        } elseif ($tab === 'taxes') {
            $this->putSection($context, 'taxes', array(
                'taxes' => (array) ($cfg['taxes'] ?? array()),
                'currencies' => (array) ($cfg['currencies'] ?? array()),
                'baseCurrency' => (string) ($cfg['baseCurrency'] ?? 'INR'),
            ));
        } elseif ($tab === 'price') {
            $this->putSection($context, 'price', array('priceBooks' => (array) ($cfg['priceBooks'] ?? array())));
            $this->syncPriceBooks($context, (array) ($cfg['priceBooks'] ?? array()));
        } elseif ($tab === 'discount') {
            $this->putSection($context, 'discounts', (array) ($cfg['discounts'] ?? array()));
        } elseif ($tab === 'approval') {
            $this->putSection($context, 'approvals', (array) ($cfg['approvals'] ?? array()));
        } elseif ($tab === 'terms') {
            $this->putSection($context, 'terms', array(
                'paymentTerms' => (array) ($cfg['paymentTerms'] ?? array()),
                'deliveryTerms' => (array) ($cfg['deliveryTerms'] ?? array()),
            ));
        } elseif ($tab === 'org') {
            $this->putSection($context, 'org', array(
                'territories' => (array) ($cfg['territories'] ?? array()),
                'teams' => (array) ($cfg['teams'] ?? array()),
            ));
        } elseif ($tab === 'targets') {
            $this->putSection($context, 'targets', (array) ($cfg['targets'] ?? array()));
        } elseif ($tab === 'notify') {
            $this->putSection($context, 'notify', (array) ($cfg['notify'] ?? array()));
        } elseif ($tab === 'field-tracking') {
            $incoming = (array) ($cfg['fieldTracking'] ?? array());
            $this->putSection($context, 'fieldTracking', $this->normalizeFieldTracking($incoming));
        } elseif ($tab === 'rules') {
            $this->putSection($context, 'rules', (array) ($cfg['rules'] ?? $cfg));
        } else {
            throw new \InvalidArgumentException('This settings tab is saved elsewhere (appearance, documents, or layouts).');
        }
        return $this->getBundle($context);
    }

    /**
     * Sales Type override → company default → system default.
     */
    public function resolveProfile(array $context, $salesTypeName = ''): array
    {
        $bundle = $this->getBundle($context);
        $name = trim((string) $salesTypeName);
        if ($name === '' || strcasecmp($name, 'All Sales') === 0) {
            $name = (string) ($bundle['defaultType'] ?? '');
        }
        $profile = $bundle;
        $profile['salesType'] = $name;
        $profile['sales_type_id'] = 0;
        $profile['pipeline'] = array();
        foreach ((array) ($bundle['typeRecords'] ?? array()) as $rec) {
            if (strcasecmp((string) ($rec['name'] ?? ''), $name) !== 0) {
                continue;
            }
            $profile['sales_type_id'] = (int) ($rec['id'] ?? 0);
            $override = array();
            if (!empty($rec['config_json'])) {
                $decoded = json_decode((string) $rec['config_json'], true);
                if (is_array($decoded)) {
                    $override = $decoded;
                }
            }
            foreach (array('opportunity', 'numbering', 'taxes', 'discounts', 'approvals', 'paymentTerms', 'deliveryTerms', 'notify') as $key) {
                if (isset($override[$key]) && $override[$key] !== null && $override[$key] !== array()) {
                    $profile[$key] = $override[$key];
                }
            }
            break;
        }
        if ($name !== '' && !empty($bundle['pipelines'][$name])) {
            $profile['pipeline'] = $bundle['pipelines'][$name];
        } elseif (!empty($bundle['pipelines']['All Sales'])) {
            $profile['pipeline'] = $bundle['pipelines']['All Sales'];
        }
        return $profile;
    }

    public function documentNumber(array $context, string $seqKey, string $logical, string $fallbackPrefix, $salesTypeName = ''): string
    {
        $profile = $this->resolveProfile($context, $salesTypeName);
        $n = (array) (($profile['numbering'][$logical] ?? array()));
        $prefix = trim((string) ($n['prefix'] ?? $fallbackPrefix));
        if ($prefix === '') {
            $prefix = $fallbackPrefix;
        }
        return $this->model->nextNumber($context, $seqKey, $prefix, $n);
    }

    public function discountApprovalThreshold(array $context, $salesTypeName = ''): float
    {
        $profile = $this->resolveProfile($context, $salesTypeName);
        $fromDisc = $profile['discounts']['maxWithoutApproval'] ?? null;
        $fromAppr = $profile['approvals']['quoteDiscountAbove'] ?? null;
        $v = $fromDisc !== null ? (float) $fromDisc : (float) ($fromAppr !== null ? $fromAppr : 10);
        return $v > 0 ? $v : 10.0;
    }

    public function firstOpenStage(array $profile): string
    {
        foreach ((array) ($profile['pipeline'] ?? array()) as $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }
            if (preg_match('/^(won|lost|on hold)$/i', $name)) {
                continue;
            }
            return $name;
        }
        return 'New Opportunity';
    }

    public function typeNameById(array $context, int $typeId): string
    {
        if ($typeId <= 0 || !$this->model->tableExists('sales_types')) {
            return '';
        }
        $b = $this->model->db()->table('sales_types')->where('id', $typeId);
        $this->model->applyTenant($b, $context);
        $row = $b->get()->getRowArray();
        return $row ? (string) ($row['name'] ?? '') : '';
    }

    protected function canManage(array $context): bool
    {
        return !empty($context['is_admin'])
            || $this->access->can($context, 'settings.manage')
            || $this->access->can($context, 'sales.settings.manage')
            || $this->access->can($context, 'sales.*');
    }

    protected function defaultTypeName(array $bundle): string
    {
        $enabled = (array) ($bundle['enabledTypes'] ?? array());
        foreach ($enabled as $name => $on) {
            if ($on && strcasecmp((string) $name, 'All Sales') !== 0) {
                return (string) $name;
            }
        }
        foreach ((array) ($bundle['typeRecords'] ?? array()) as $rec) {
            if (!empty($rec['is_active']) && strcasecmp((string) ($rec['name'] ?? ''), 'All Sales') !== 0) {
                return (string) $rec['name'];
            }
        }
        return 'B2B Sales';
    }

    /**
     * @param array<string,mixed> $saved
     * @return array<string,mixed>
     */
    protected function normalizeFieldTracking(array $saved): array
    {
        $displayIn = (array) ($saved['display'] ?? array());
        $draftIn = (array) ($saved['stationary'] ?? array());
        $refresh = (int) ($displayIn['refreshMs'] ?? 30000);
        if (!in_array($refresh, array(0, 15000, 30000, 60000), true)) {
            $refresh = 30000;
        }
        $gap = (int) ($displayIn['gapSeconds'] ?? 300);
        if (!in_array($gap, array(120, 300, 600), true)) {
            $gap = 300;
        }
        $threshold = (int) ($draftIn['thresholdMinutes'] ?? 10);
        if (!in_array($threshold, array(5, 10, 15, 30), true)) {
            $threshold = 10;
        }
        $radius = (int) ($draftIn['radiusMeters'] ?? 100);
        if (!in_array($radius, array(50, 100, 200), true)) {
            $radius = 100;
        }
        $accuracy = (int) ($draftIn['maxAccuracyMeters'] ?? 50);
        if (!in_array($accuracy, array(20, 50, 100), true)) {
            $accuracy = 50;
        }
        $freshness = (int) ($draftIn['gpsFreshnessSeconds'] ?? 120);
        if (!in_array($freshness, array(60, 120, 180, 300), true)) {
            $freshness = 120;
        }
        $samples = (int) ($draftIn['minimumValidSamples'] ?? 3);
        if ($samples < 3 || $samples > 12) {
            $samples = 3;
        }
        $cooldown = (int) ($draftIn['cooldownMinutes'] ?? 30);
        if (!in_array($cooldown, array(15, 30, 60), true)) {
            $cooldown = 30;
        }
        $desired = strtolower(trim((string) ($draftIn['desired'] ?? 'enabled')));
        if (!in_array($desired, array('enabled', 'disabled'), true)) {
            $desired = 'enabled';
        }

        return array(
            'display' => array(
                'refreshMs' => $refresh,
                'gapSeconds' => $gap,
                'showEmployeeMarkers' => $this->settingsFlag($displayIn, 'showEmployeeMarkers', true),
                'showRoutes' => $this->settingsFlag($displayIn, 'showRoutes', true),
                'showCustomerVisits' => $this->settingsFlag($displayIn, 'showCustomerVisits', true),
                'showFreshness' => $this->settingsFlag($displayIn, 'showFreshness', true),
                'showTrackingStatus' => $this->settingsFlag($displayIn, 'showTrackingStatus', true),
                'showStopMarkers' => false,
            ),
            'stationary' => array(
                'desired' => $desired,
                'monitoring' => 'inactive',
                'thresholdMinutes' => $threshold,
                'radiusMeters' => $radius,
                'maxAccuracyMeters' => $accuracy,
                'gpsFreshnessSeconds' => $freshness,
                'minimumValidSamples' => $samples,
                'cooldownMinutes' => $cooldown,
                'notifyManager' => $this->settingsFlag($draftIn, 'notifyManager', true),
                'excludeApprovedVisits' => false,
                'excludeApprovedBreaks' => false,
                'excludeOffDuty' => false,
                'staleIsNotStationary' => true,
                'acknowledgementDesired' => $this->settingsFlag($draftIn, 'acknowledgementDesired', true),
            ),
        );
    }

    /**
     * @param array<string,mixed> $source
     */
    protected function settingsFlag(array $source, string $key, bool $default): bool
    {
        if (!array_key_exists($key, $source)) {
            return $default;
        }
        $value = $source[$key];
        if (is_bool($value)) {
            return $value;
        }
        $text = strtolower(trim((string) $value));
        if (in_array($text, array('1', 'true', 'yes', 'on'), true)) {
            return true;
        }
        if (in_array($text, array('0', 'false', 'no', 'off', ''), true)) {
            return false;
        }
        return $default;
    }

    protected function getSection(array $context, string $section, int $salesTypeId = 0): array
    {
        if (!$this->model->tableExists('sales_company_settings') || $section === '') {
            return array();
        }
        $b = $this->model->db()->table('sales_company_settings');
        $this->model->applyTenant($b, $context);
        $b->where('section_key', $section)->where('sales_type_id', $salesTypeId);
        $row = $b->get()->getRowArray();
        if (!$row) {
            return array();
        }
        $json = json_decode((string) ($row['settings_json'] ?? '{}'), true);
        return is_array($json) ? $json : array();
    }

    protected function putSection(array $context, string $section, array $settings, int $salesTypeId = 0): void
    {
        if (!$this->model->tableExists('sales_company_settings')) {
            throw new \RuntimeException('Sales settings table is not available.');
        }
        $now = date('Y-m-d H:i:s');
        $b = $this->model->db()->table('sales_company_settings');
        $this->model->applyTenant($b, $context);
        $existing = $b->where('section_key', $section)->where('sales_type_id', $salesTypeId)->get()->getRowArray();
        $payload = array(
            'settings_json' => json_encode($settings),
            'updated_by' => $this->model->userId($context),
            'updated_at' => $now,
        );
        if ($existing) {
            $this->model->db()->table('sales_company_settings')->where('id', (int) $existing['id'])->update($payload);
            return;
        }
        $this->model->db()->table('sales_company_settings')->insert(array(
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'sales_type_id' => $salesTypeId,
            'section_key' => $section,
            'settings_json' => $payload['settings_json'],
            'updated_by' => $payload['updated_by'],
            'updated_at' => $now,
        ));
    }

    protected function typesAndPipelinesFromDb(array $context): array
    {
        $out = array('enabledTypes' => array(), 'customTypes' => array(), 'pipelines' => array(), 'records' => array());
        if (!$this->model->tableExists('sales_types')) {
            return $out;
        }
        $tb = $this->model->db()->table('sales_types');
        $this->model->applyTenant($tb, $context);
        if ($this->model->db()->fieldExists('deleted_at', 'sales_types')) {
            $tb->where('deleted_at', null);
        }
        $types = $tb->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
        $catalog = array(
            'B2B Sales', 'B2C Sales', 'Retail Sales', 'Wholesale Sales', 'Direct Sales',
            'Channel / Distributor Sales', 'Inside Sales', 'Field Sales', 'Enterprise Sales',
            'E-commerce Sales', 'Service Sales', 'Subscription Sales',
        );
        foreach ($types as $t) {
            $name = (string) ($t['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $out['records'][] = $t;
            $out['enabledTypes'][$name] = !empty($t['is_active']);
            if (!in_array($name, $catalog, true)) {
                $out['customTypes'][] = $name;
            }
            $out['pipelines'][$name] = $this->stageNamesForType($context, $t);
        }
        return $out;
    }

    protected function stageNamesForType(array $context, array $typeRow): array
    {
        if (!$this->model->tableExists('sales_pipelines') || !$this->model->tableExists('sales_pipeline_stages')) {
            return array();
        }
        $pb = $this->model->db()->table('sales_pipelines')->where('sales_type_id', (int) $typeRow['id'])->where('is_active', 1);
        $this->model->applyTenant($pb, $context);
        $pipe = $pb->orderBy('is_default', 'DESC')->orderBy('id', 'ASC')->get()->getRowArray();
        if (!$pipe) {
            return array();
        }
        $rows = $this->model->db()->table('sales_pipeline_stages')
            ->where('pipeline_id', (int) $pipe['id'])
            ->orderBy('sort_order', 'ASC')
            ->get()->getResultArray();
        $names = array();
        foreach ($rows as $st) {
            $n = trim((string) ($st['name'] ?? ''));
            if ($n !== '') {
                $names[] = $n;
            }
        }
        return $names;
    }

    protected function saveTypes(array $context, array $cfg): void
    {
        if (!$this->model->tableExists('sales_types')) {
            throw new \RuntimeException('sales_types is not available.');
        }
        $enabled = (array) ($cfg['enabledTypes'] ?? array());
        $custom = (array) ($cfg['customTypes'] ?? array());
        $this->putSection($context, 'types', array('enabledTypes' => $enabled, 'customTypes' => $custom));
        $names = array();
        foreach ($enabled as $name => $on) {
            $name = trim((string) $name);
            if ($name === '' || strcasecmp($name, 'All Sales') === 0) {
                continue;
            }
            $names[$name] = (bool) $on;
        }
        foreach ($custom as $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }
            if (!isset($names[$name])) {
                $names[$name] = true;
            }
        }
        $now = date('Y-m-d H:i:s');
        $sort = 0;
        foreach ($names as $name => $on) {
            $sort++;
            $row = $this->findType($context, $name);
            $payload = array(
                'name' => $name,
                'is_active' => $on ? 1 : 0,
                'sort_order' => $sort,
                'updated_at' => $now,
                'updated_by' => $this->model->userId($context),
            );
            if ($row) {
                $upd = array('is_active' => $payload['is_active'], 'sort_order' => $sort, 'updated_at' => $now);
                if ($this->model->db()->fieldExists('updated_by', 'sales_types')) {
                    $upd['updated_by'] = $payload['updated_by'];
                }
                $this->model->db()->table('sales_types')->where('id', (int) $row['id'])->update($upd);
            } else {
                $ins = array(
                    'company_id' => max(1, $this->model->companyId($context)),
                    'brand_id' => max(1, $this->model->brandId($context)),
                    'code' => $this->typeCode($name),
                    'name' => $name,
                    'is_active' => $on ? 1 : 0,
                    'sort_order' => $sort,
                    'created_at' => $now,
                    'updated_at' => $now,
                );
                if ($this->model->db()->fieldExists('created_by', 'sales_types')) {
                    $ins['created_by'] = $this->model->userId($context);
                }
                $this->model->db()->table('sales_types')->insert($ins);
            }
        }
        $tb = $this->model->db()->table('sales_types');
        $this->model->applyTenant($tb, $context);
        foreach ($tb->get()->getResultArray() as $existing) {
            $n = (string) ($existing['name'] ?? '');
            if ($n !== '' && !isset($names[$n])) {
                $this->model->db()->table('sales_types')->where('id', (int) $existing['id'])->update(array(
                    'is_active' => 0,
                    'updated_at' => $now,
                ));
            }
        }
    }

    protected function savePipeline(array $context, array $cfg): void
    {
        $pipelines = (array) ($cfg['pipelines'] ?? array());
        if (!$pipelines) {
            throw new \InvalidArgumentException('Pipeline stages are required.');
        }
        foreach ($pipelines as $typeName => $stages) {
            $typeName = trim((string) $typeName);
            if ($typeName === '' || strcasecmp($typeName, 'All Sales') === 0) {
                continue;
            }
            $type = $this->findType($context, $typeName);
            if (!$type) {
                $this->saveTypes($context, array(
                    'enabledTypes' => array($typeName => true),
                    'customTypes' => array($typeName),
                ));
                $type = $this->findType($context, $typeName);
            }
            if (!$type) {
                continue;
            }
            $this->replacePipeline($context, $type, is_array($stages) ? $stages : array());
        }
    }

    protected function replacePipeline(array $context, array $type, array $stageNames): void
    {
        if (!$this->model->tableExists('sales_pipelines') || !$this->model->tableExists('sales_pipeline_stages')) {
            return;
        }
        $names = array();
        foreach ($stageNames as $n) {
            $n = trim((string) $n);
            if ($n !== '' && !in_array($n, $names, true)) {
                $names[] = $n;
            }
        }
        if (!$names) {
            throw new \InvalidArgumentException('Add at least one pipeline stage.');
        }
        $now = date('Y-m-d H:i:s');
        $pb = $this->model->db()->table('sales_pipelines')->where('sales_type_id', (int) $type['id']);
        $this->model->applyTenant($pb, $context);
        $pipe = $pb->orderBy('is_default', 'DESC')->orderBy('id', 'ASC')->get()->getRowArray();
        if (!$pipe) {
            $this->model->db()->table('sales_pipelines')->insert(array(
                'company_id' => max(1, $this->model->companyId($context)),
                'brand_id' => max(1, $this->model->brandId($context)),
                'sales_type_id' => (int) $type['id'],
                'code' => $this->typeCode((string) (!empty($type['code']) ? $type['code'] : $type['name'])) . '_pipe',
                'name' => ((string) $type['name']) . ' Pipeline',
                'is_default' => 1,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ));
            $pipeId = (int) $this->model->db()->insertID();
        } else {
            $pipeId = (int) $pipe['id'];
            $this->model->db()->table('sales_pipelines')->where('id', $pipeId)->update(array('updated_at' => $now, 'is_active' => 1));
        }
        $existing = $this->model->db()->table('sales_pipeline_stages')->where('pipeline_id', $pipeId)->orderBy('sort_order', 'ASC')->get()->getResultArray();
        $ids = array();
        $lostId = 0;
        $wonId = 0;
        foreach ($names as $i => $name) {
            $cat = 'open';
            $term = 0;
            $prob = min(90, 10 + ($i * 8));
            if (preg_match('/^won$/i', $name) || stripos($name, 'closed won') !== false) {
                $cat = 'won';
                $term = 1;
                $prob = 100;
            }
            if (preg_match('/^lost$/i', $name) || stripos($name, 'closed lost') !== false) {
                $cat = 'lost';
                $term = 1;
                $prob = 0;
            }
            $req = null;
            if (preg_match('/requirement|need assessment/i', $name)) {
                $req = json_encode(array('requirement'));
            }
            $row = isset($existing[$i]) ? $existing[$i] : null;
            if ($row) {
                $this->model->db()->table('sales_pipeline_stages')->where('id', (int) $row['id'])->update(array(
                    'name' => $name,
                    'code' => $this->typeCode($name),
                    'category' => $cat,
                    'probability' => $prob,
                    'is_terminal' => $term,
                    'sort_order' => $i + 1,
                    'required_fields_json' => $req,
                ));
                $sid = (int) $row['id'];
            } else {
                $this->model->db()->table('sales_pipeline_stages')->insert(array(
                    'pipeline_id' => $pipeId,
                    'code' => $this->typeCode($name),
                    'name' => $name,
                    'category' => $cat,
                    'probability' => $prob,
                    'color' => null,
                    'sla_days' => null,
                    'is_terminal' => $term,
                    'sort_order' => $i + 1,
                    'required_fields_json' => $req,
                    'created_at' => $now,
                ));
                $sid = (int) $this->model->db()->insertID();
            }
            $ids[] = $sid;
            if ($cat === 'won') {
                $wonId = $sid;
            }
            if ($cat === 'lost') {
                $lostId = $sid;
            }
        }
        if (count($existing) > count($names)) {
            for ($i = count($names); $i < count($existing); $i++) {
                $sid = (int) $existing[$i]['id'];
                $used = 0;
                if ($this->model->tableExists('sales_deals') && $this->model->db()->fieldExists('stage_id', 'sales_deals')) {
                    $used = (int) $this->model->db()->table('sales_deals')->where('stage_id', $sid)->countAllResults();
                }
                if ($used === 0) {
                    $this->model->db()->table('sales_pipeline_stages')->where('id', $sid)->delete();
                }
            }
        }
        if ($this->model->tableExists('sales_pipeline_transitions')) {
            $this->model->db()->table('sales_pipeline_transitions')->where('pipeline_id', $pipeId)->delete();
            for ($i = 0; $i < count($ids) - 1; $i++) {
                $this->model->db()->table('sales_pipeline_transitions')->insert(array(
                    'pipeline_id' => $pipeId,
                    'from_stage_id' => $ids[$i],
                    'to_stage_id' => $ids[$i + 1],
                    'allow_backward' => 1,
                    'requires_approval' => 0,
                    'created_at' => $now,
                ));
            }
            if ($lostId) {
                foreach ($ids as $sid) {
                    if ($sid === $lostId || $sid === $wonId) {
                        continue;
                    }
                    $this->model->db()->table('sales_pipeline_transitions')->insert(array(
                        'pipeline_id' => $pipeId,
                        'from_stage_id' => $sid,
                        'to_stage_id' => $lostId,
                        'allow_backward' => 0,
                        'requires_approval' => 0,
                        'created_at' => $now,
                    ));
                }
            }
        }
    }

    protected function findType(array $context, string $name): ?array
    {
        if (!$this->model->tableExists('sales_types') || $name === '') {
            return null;
        }
        $b = $this->model->db()->table('sales_types');
        $this->model->applyTenant($b, $context);
        $row = $b->groupStart()->where('name', $name)->orWhere('code', $this->typeCode($name))->groupEnd()->get()->getRowArray();
        return $row ?: null;
    }

    protected function typeCode(string $name): string
    {
        $code = strtolower(trim($name));
        $code = preg_replace('/[^a-z0-9]+/', '_', $code);
        $code = trim((string) $code, '_');
        return $code !== '' ? substr($code, 0, 64) : 'type';
    }

    protected function syncSequencePrefixes(array $context, array $numbering): void
    {
        if (!$this->model->tableExists('sales_sequence_numbers')) {
            return;
        }
        $map = array(
            'inquiry' => 'LEAD',
            'opportunity' => 'DEAL',
            'quote' => 'QUO',
            'order' => 'SO',
            'invoice' => 'INV',
            'payment' => 'PAY',
            'return' => 'RET',
        );
        foreach ($map as $logical => $docType) {
            $n = (array) ($numbering[$logical] ?? array());
            if (empty($n['prefix'])) {
                continue;
            }
            $b = $this->model->db()->table('sales_sequence_numbers');
            $this->model->applyTenant($b, $context);
            if ($this->model->db()->fieldExists('doc_type', 'sales_sequence_numbers')) {
                $b->where('doc_type', $docType);
            } else {
                continue;
            }
            $row = $b->get()->getRowArray();
            $upd = array('prefix' => rtrim((string) $n['prefix'], '-'));
            if ($this->model->db()->fieldExists('include_year', 'sales_sequence_numbers')) {
                $upd['include_year'] = !empty($n['year']) ? 1 : 0;
            }
            if ($this->model->db()->fieldExists('padding', 'sales_sequence_numbers')) {
                $upd['padding'] = max(2, min(8, (int) ($n['digits'] ?? 4)));
            }
            $upd['updated_at'] = date('Y-m-d H:i:s');
            if ($row) {
                $this->model->db()->table('sales_sequence_numbers')->where('id', (int) $row['id'])->update($upd);
            }
        }
    }

    protected function syncPriceBooks(array $context, array $books): void
    {
        if (!$this->model->tableExists('sales_price_books')) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        foreach ($books as $book) {
            $name = trim((string) ($book['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $b = $this->model->db()->table('sales_price_books');
            $this->model->applyTenant($b, $context);
            $existing = $b->where('name', $name)->get()->getRowArray();
            $payload = array(
                'currency' => (string) ($book['currency'] ?? 'INR'),
                'effective_from' => $this->dateOrNull($book['from'] ?? null),
                'effective_to' => $this->dateOrNull($book['until'] ?? null),
                'is_active' => strcasecmp((string) ($book['status'] ?? 'Active'), 'Active') === 0 ? 1 : 0,
                'updated_at' => $now,
            );
            if ($existing) {
                $this->model->db()->table('sales_price_books')->where('id', (int) $existing['id'])->update($payload);
            } else {
                $payload['company_id'] = max(1, $this->model->companyId($context));
                $payload['brand_id'] = max(1, $this->model->brandId($context));
                $payload['name'] = $name;
                $payload['created_at'] = $now;
                $this->model->db()->table('sales_price_books')->insert($payload);
            }
        }
    }

    protected function dateOrNull($value): ?string
    {
        $v = trim((string) $value);
        if ($v === '') {
            return null;
        }
        $ts = strtotime($v);
        return $ts ? date('Y-m-d', $ts) : null;
    }
}
