<?php

namespace App\Services\Crm;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Sales\SalesBaseModel;

/**
 * Lightweight company-scoped CRM metadata (fields, statuses, sources, parameters).
 * Seeds defaults once per tenant. Does not replace Phase 3/5/6 services.
 */
class CrmLeadConfigService
{
    const ALLOWED_FIELD_TYPES = array(
        'text', 'textarea', 'number', 'currency', 'percentage', 'date', 'datetime',
        'boolean', 'dropdown', 'multi-select', 'email', 'phone', 'url', 'integer',
    );

    /** @var SalesBaseModel */
    protected $dbModel;

    public function __construct()
    {
        (new SalesCrmSchemaInstaller())->ensureCrmLeadManagementSchema();
        $this->dbModel = new SalesBaseModel();
    }

    public function catalog(array $context): array
    {
        $this->ensureSeeded($context);
        return array(
            'fields' => $this->listRows($context, 'crm_lead_fields', 'sort_order'),
            'parameters' => $this->listRows($context, 'crm_lead_parameters', 'sort_order'),
            'statuses' => $this->listRows($context, 'crm_lead_statuses', 'sort_order'),
            'sources' => $this->listSources($context),
            'scoring_rules' => $this->listRows($context, 'crm_lead_scoring_rules', 'sort_order'),
            'scoring_bands' => $this->listRows($context, 'crm_lead_score_bands', 'sort_order'),
            'duplicate_rules' => $this->listRows($context, 'crm_lead_duplicate_rules', 'sort_order'),
            'conversion_rules' => $this->listRows($context, 'crm_lead_conversion_rules', 'id'),
            'pipelines' => $this->listPipelines($context),
            'mandatory_fields' => $this->listRows($context, 'crm_mandatory_field_rules', 'id'),
            'saved_views' => $this->listVisibleViews($context),
            'saved_filters' => $this->listVisibleFilters($context),
            'field_types' => self::ALLOWED_FIELD_TYPES,
            'conversion' => $this->conversionSettings($context),
        );
    }

    public function listResource(array $context, string $resource): array
    {
        $this->ensureSeeded($context);
        $map = array(
            'lead-fields' => array('crm_lead_fields', 'sort_order'),
            'lead-parameters' => array('crm_lead_parameters', 'sort_order'),
            'lead-statuses' => array('crm_lead_statuses', 'sort_order'),
            'lead-sources' => array('crm_lead_sources', 'id'),
            'scoring-rules' => array('crm_lead_scoring_rules', 'sort_order'),
            'scoring-bands' => array('crm_lead_score_bands', 'sort_order'),
            'duplicate-rules' => array('crm_lead_duplicate_rules', 'sort_order'),
            'conversion-rules' => array('crm_lead_conversion_rules', 'id'),
            'mandatory-fields' => array('crm_mandatory_field_rules', 'id'),
            'saved-views' => array('crm_saved_views', 'id'),
            'saved-filters' => array('crm_saved_filters', 'id'),
        );
        if ($resource === 'pipelines') {
            return array('items' => $this->listPipelines($context));
        }
        if ($resource === 'lead-sources') {
            return array('items' => $this->listSources($context));
        }
        if (!isset($map[$resource])) {
            throw new \InvalidArgumentException('Unknown CRM settings resource.');
        }
        return array('items' => $this->listRows($context, $map[$resource][0], $map[$resource][1]));
    }

    public function saveResource(array $context, string $resource, array $payload, int $id = 0): array
    {
        $this->ensureSeeded($context);
        if ($resource === 'lead-fields') {
            return $this->saveField($context, $payload, $id);
        }
        if ($resource === 'lead-parameters') {
            return $this->saveParameter($context, $payload, $id);
        }
        if ($resource === 'lead-statuses') {
            return $this->saveStatus($context, $payload, $id);
        }
        if ($resource === 'lead-sources') {
            return $this->saveSource($context, $payload, $id);
        }
        if ($resource === 'scoring-rules') {
            return $this->saveScoringRule($context, $payload, $id);
        }
        if ($resource === 'scoring-bands') {
            return $this->saveScoringBand($context, $payload, $id);
        }
        if ($resource === 'duplicate-rules') {
            return $this->saveDuplicateRule($context, $payload, $id);
        }
        if ($resource === 'conversion-rules') {
            return $this->saveConversionRule($context, $payload, $id);
        }
        if ($resource === 'pipelines') {
            return $this->savePipeline($context, $payload, $id);
        }
        if ($resource === 'mandatory-fields') {
            return $this->saveMandatory($context, $payload, $id);
        }
        if ($resource === 'saved-views') {
            return $this->saveView($context, $payload, $id);
        }
        if ($resource === 'saved-filters') {
            return $this->saveFilter($context, $payload, $id);
        }
        throw new \InvalidArgumentException('Unknown CRM settings resource.');
    }

    public function disableResource(array $context, string $resource, int $id): array
    {
        $table = $this->tableForResource($resource);
        $row = $this->findRow($context, $table, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Record not found.');
        }
        // Never hard-delete referenced configuration (sources, statuses, fields).
        $this->updateTable($context, $table, $id, array('is_active' => 0));
        $msg = ($resource === 'lead-sources' && $this->sourceInUse($context, $row))
            ? 'Source is in use; it was disabled, not deleted.'
            : null;
        return array('id' => $id, 'disabled' => true, 'message' => $msg);
    }

    public function ensureSeeded(array $context): void
    {
        if (!$this->dbModel->tableExists('crm_lead_fields')) {
            return;
        }
        $b = $this->dbModel->db()->table('crm_lead_fields');
        $this->dbModel->applyTenant($b, $context);
        if ((int) $b->countAllResults() > 0) {
            $this->ensureSourceDefaults($context);
            $this->ensureHandoffPipelineStages($context);
            return;
        }
        foreach ($this->defaultFields() as $i => $row) {
            $this->insertTable($context, 'crm_lead_fields', array_merge($row, array('sort_order' => ($i + 1) * 10)));
        }
        foreach ($this->defaultParameters() as $i => $row) {
            $this->insertTable($context, 'crm_lead_parameters', array_merge($row, array('sort_order' => ($i + 1) * 10)));
        }
        foreach ($this->defaultStatuses() as $i => $row) {
            $this->insertTable($context, 'crm_lead_statuses', array_merge($row, array('sort_order' => ($i + 1) * 10)));
        }
        $this->ensureSourceDefaults($context);
        foreach ($this->defaultScoringRules() as $i => $row) {
            $this->insertTable($context, 'crm_lead_scoring_rules', array_merge($row, array('sort_order' => ($i + 1) * 10)));
        }
        foreach ($this->defaultScoringBands() as $i => $row) {
            $this->insertTable($context, 'crm_lead_score_bands', array_merge($row, array('sort_order' => ($i + 1) * 10)));
        }
        foreach ($this->defaultDuplicateRules() as $i => $row) {
            $this->insertTable($context, 'crm_lead_duplicate_rules', array_merge($row, array('sort_order' => ($i + 1) * 10)));
        }
        $this->insertTable($context, 'crm_lead_conversion_rules', array(
            'rule_key' => 'default',
            'label' => 'Qualified lead creates Account, Contact and Opportunity',
            'settings_json' => json_encode(array(
                'require_qualified' => true,
                'dedupe_account' => true,
                'dedupe_contact' => true,
                'keep_lead' => true,
                'lost_reasons' => array('Price', 'Competitor', 'No budget', 'Timing', 'Lost to no decision', 'Other'),
                'nurture_reasons' => array('Not now', 'Budget next year', 'Evaluating later', 'No urgency', 'Other'),
            )),
            'is_active' => 1,
        ));
        $this->seedDefaultPipeline($context);
        $this->ensureHandoffPipelineStages($context);
        foreach ($this->defaultSavedViews() as $row) {
            $this->insertTable($context, 'crm_saved_views', $row);
        }
        $this->syncQualificationSettings($context);
    }

    public function validateFieldKey(string $key, bool $allowSystem = false): string
    {
        $key = strtolower(trim($key));
        $key = preg_replace('/[^a-z0-9_]/', '_', $key);
        $key = trim((string) $key, '_');
        if ($key === '' || !preg_match('/^[a-z][a-z0-9_]{0,62}$/', $key)) {
            throw new \InvalidArgumentException('Field key must start with a letter and use only letters, numbers and underscores.');
        }
        $reserved = array(
            'id', 'lead_no', 'numeric_id', 'company_id', 'brand_id', 'deleted_at',
            'origin_module', 'created_at', 'updated_at', 'created_by', 'updated_by',
        );
        if (!$allowSystem && in_array($key, $reserved, true)) {
            throw new \InvalidArgumentException('Field key is reserved.');
        }
        return $key;
    }

    public function activeStatuses(array $context): array
    {
        $this->ensureSeeded($context);
        return $this->listRows($context, 'crm_lead_statuses', 'sort_order', true);
    }

    public function activeParameters(array $context): array
    {
        $this->ensureSeeded($context);
        return $this->listRows($context, 'crm_lead_parameters', 'sort_order', true);
    }

    public function activeFields(array $context): array
    {
        $this->ensureSeeded($context);
        return $this->listRows($context, 'crm_lead_fields', 'sort_order', true);
    }

    public function saveLeadFieldValues(array $context, int $leadId, array $payload): void
    {
        if ($leadId <= 0 || !$this->dbModel->tableExists('crm_lead_field_values')) {
            return;
        }
        $fields = $this->activeFields($context);
        $custom = isset($payload['custom_fields']) && is_array($payload['custom_fields']) ? $payload['custom_fields'] : array();
        foreach ($fields as $f) {
            if (!empty($f['is_system'])) {
                continue;
            }
            $key = (string) $f['field_key'];
            if (!array_key_exists($key, $payload) && !array_key_exists($key, $custom)) {
                continue;
            }
            $raw = array_key_exists($key, $custom) ? $custom[$key] : $payload[$key];
            $text = is_array($raw) ? json_encode($raw) : trim((string) $raw);
            $number = is_numeric($raw) ? (float) $raw : null;
            $date = null;
            if (in_array((string) $f['field_type'], array('date', 'datetime'), true) && $text !== '') {
                $date = substr($text, 0, 10);
            }
            $existing = $this->dbModel->db()->table('crm_lead_field_values')
                ->where('lead_id', $leadId)
                ->where('field_key', $key)
                ->get()->getRowArray();
            $row = array(
                'company_id' => $this->dbModel->companyId($context),
                'brand_id' => $this->dbModel->brandId($context),
                'lead_id' => $leadId,
                'field_key' => $key,
                'value_text' => $text,
                'value_number' => $number,
                'value_date' => $date,
            );
            if ($existing) {
                $this->dbModel->db()->table('crm_lead_field_values')->where('id', (int) $existing['id'])->update($row);
            } else {
                $row['created_at'] = date('Y-m-d H:i:s');
                $this->dbModel->db()->table('crm_lead_field_values')->insert($row);
            }
        }
        if ($this->dbModel->tableExists('sales_leads') && $this->dbModel->db()->fieldExists('custom_json', 'sales_leads') && $custom) {
            $this->dbModel->db()->table('sales_leads')->where('id', $leadId)->update(array(
                'custom_json' => json_encode($custom),
            ));
        }
    }

    public function loadLeadFieldValues(array $context, int $leadId): array
    {
        if ($leadId <= 0 || !$this->dbModel->tableExists('crm_lead_field_values')) {
            return array();
        }
        $b = $this->dbModel->db()->table('crm_lead_field_values');
        $this->dbModel->applyTenant($b, $context);
        $b->where('lead_id', $leadId);
        $out = array();
        foreach ($b->get()->getResultArray() as $row) {
            $out[(string) $row['field_key']] = $row['value_text'] !== null && $row['value_text'] !== ''
                ? $row['value_text']
                : ($row['value_number'] !== null ? $row['value_number'] : $row['value_date']);
        }
        return $out;
    }

    public function conversionSettings(array $context): array
    {
        $this->ensureSeeded($context);
        $rows = $this->listRows($context, 'crm_lead_conversion_rules', 'id', true);
        $json = array();
        if (!empty($rows[0]['settings_json'])) {
            $decoded = json_decode((string) $rows[0]['settings_json'], true);
            $json = is_array($decoded) ? $decoded : array();
        }
        return array_merge(array(
            'require_qualified' => true,
            'dedupe_account' => true,
            'dedupe_contact' => true,
            'keep_lead' => true,
            'lost_reasons' => array('Price', 'Competitor', 'No budget', 'Timing', 'Lost to no decision', 'Other'),
            'nurture_reasons' => array('Not now', 'Budget next year', 'Evaluating later', 'No urgency', 'Other'),
        ), $json);
    }

    protected function saveField(array $context, array $payload, int $id): array
    {
        $label = trim((string) ($payload['label'] ?? ''));
        if ($label === '') {
            throw new \InvalidArgumentException('Field label is required.');
        }
        $type = strtolower(trim((string) ($payload['field_type'] ?? $payload['type'] ?? 'text')));
        if (!in_array($type, self::ALLOWED_FIELD_TYPES, true)) {
            throw new \InvalidArgumentException('Unsupported field type.');
        }
        $existing = $id > 0 ? $this->findRow($context, 'crm_lead_fields', $id) : null;
        $isSystem = $existing ? !empty($existing['is_system']) : !empty($payload['is_system']);
        $key = $this->validateFieldKey((string) ($payload['field_key'] ?? $payload['key'] ?? $label), $isSystem);
        if ($id <= 0 && $this->keyExists($context, 'crm_lead_fields', 'field_key', $key, 0)) {
            throw new \InvalidArgumentException('A field with this key already exists.');
        }
        $data = array(
            'field_key' => $key,
            'label' => $label,
            'field_type' => $type,
            'options_json' => $this->encodeOptions($payload['options'] ?? $payload['options_json'] ?? null),
            'maps_to' => $isSystem ? (string) ($existing['maps_to'] ?? $payload['maps_to'] ?? '') : null,
            'is_system' => $isSystem ? 1 : 0,
            'is_required' => !empty($payload['is_required'] ?? $payload['required']) ? 1 : 0,
            'is_filterable' => isset($payload['is_filterable']) ? (int) (bool) $payload['is_filterable'] : (isset($payload['filterable']) ? (int) (bool) $payload['filterable'] : 1),
            'visible_list' => isset($payload['visible_list']) ? (int) (bool) $payload['visible_list'] : 1,
            'visible_detail' => isset($payload['visible_detail']) ? (int) (bool) $payload['visible_detail'] : 1,
            'visible_reports' => isset($payload['visible_reports']) ? (int) (bool) $payload['visible_reports'] : 1,
            'is_searchable' => !empty($payload['is_searchable'] ?? $payload['searchable']) ? 1 : 0,
            'sort_order' => (int) ($payload['sort_order'] ?? $payload['display_order'] ?? 10),
            'is_active' => isset($payload['is_active']) ? (int) (bool) $payload['is_active'] : 1,
            'updated_by' => $this->dbModel->userId($context),
        );
        if ($isSystem) {
            unset($data['field_key'], $data['is_system'], $data['maps_to']);
        }
        if ($id > 0) {
            $this->updateTable($context, 'crm_lead_fields', $id, $data);
            return $this->findRow($context, 'crm_lead_fields', $id);
        }
        $data['created_by'] = $this->dbModel->userId($context);
        $newId = $this->insertTable($context, 'crm_lead_fields', $data);
        return $this->findRow($context, 'crm_lead_fields', $newId);
    }

    protected function saveParameter(array $context, array $payload, int $id): array
    {
        $label = trim((string) ($payload['label'] ?? ''));
        if ($label === '') {
            throw new \InvalidArgumentException('Parameter label is required.');
        }
        $key = $this->validateFieldKey((string) ($payload['param_key'] ?? $payload['key'] ?? $label), true);
        $type = strtolower(trim((string) ($payload['param_type'] ?? $payload['type'] ?? 'boolean')));
        if (!in_array($type, self::ALLOWED_FIELD_TYPES, true)) {
            $type = 'boolean';
        }
        $data = array(
            'param_key' => $key,
            'label' => $label,
            'question' => trim((string) ($payload['question'] ?? $label)),
            'param_type' => $type,
            'options_json' => $this->encodeOptions($payload['options'] ?? $payload['options_json'] ?? null),
            'weight' => (int) ($payload['weight'] ?? 10),
            'required_for_qualification' => !empty($payload['required_for_qualification'] ?? $payload['required']) ? 1 : 0,
            'qualification_impact' => (string) ($payload['qualification_impact'] ?? 'score'),
            'sort_order' => (int) ($payload['sort_order'] ?? 10),
            'is_active' => isset($payload['is_active']) ? (int) (bool) $payload['is_active'] : 1,
            'updated_by' => $this->dbModel->userId($context),
        );
        if ($id > 0) {
            $this->updateTable($context, 'crm_lead_parameters', $id, $data);
            $row = $this->findRow($context, 'crm_lead_parameters', $id);
        } else {
            if ($this->keyExists($context, 'crm_lead_parameters', 'param_key', $key, 0)) {
                throw new \InvalidArgumentException('A parameter with this key already exists.');
            }
            $data['created_by'] = $this->dbModel->userId($context);
            $newId = $this->insertTable($context, 'crm_lead_parameters', $data);
            $row = $this->findRow($context, 'crm_lead_parameters', $newId);
        }
        $this->syncQualificationSettings($context);
        return $row;
    }

    protected function saveStatus(array $context, array $payload, int $id): array
    {
        $name = trim((string) ($payload['name'] ?? $payload['label'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Status name is required.');
        }
        $key = $this->validateFieldKey((string) ($payload['status_key'] ?? $payload['key'] ?? $name), true);
        $next = $payload['allowed_next'] ?? $payload['allowed_next_json'] ?? array();
        if (is_string($next)) {
            $decoded = json_decode($next, true);
            $next = is_array($decoded) ? $decoded : array_filter(array_map('trim', explode(',', $next)));
        }
        $data = array(
            'status_key' => $key,
            'name' => $name,
            'color' => (string) ($payload['color'] ?? ''),
            'is_terminal' => !empty($payload['is_terminal'] ?? $payload['terminal']) ? 1 : 0,
            'allowed_next_json' => json_encode(array_values((array) $next)),
            'sort_order' => (int) ($payload['sort_order'] ?? 10),
            'is_active' => isset($payload['is_active']) ? (int) (bool) $payload['is_active'] : 1,
            'updated_by' => $this->dbModel->userId($context),
        );
        if ($id > 0) {
            $this->updateTable($context, 'crm_lead_statuses', $id, $data);
            return $this->findRow($context, 'crm_lead_statuses', $id);
        }
        if ($this->keyExists($context, 'crm_lead_statuses', 'status_key', $key, 0)) {
            throw new \InvalidArgumentException('A status with this key already exists.');
        }
        $data['created_by'] = $this->dbModel->userId($context);
        $newId = $this->insertTable($context, 'crm_lead_statuses', $data);
        return $this->findRow($context, 'crm_lead_statuses', $newId);
    }

    protected function saveSource(array $context, array $payload, int $id): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Source name is required.');
        }
        $code = $this->validateFieldKey((string) ($payload['code'] ?? $payload['key'] ?? $name), true);
        $data = array(
            'code' => $code,
            'name' => $name,
            'channel_group' => (string) ($payload['channel_group'] ?? $payload['group'] ?? ''),
            'is_active' => isset($payload['is_active']) ? (int) (bool) $payload['is_active'] : 1,
        );
        if ($this->dbModel->db()->fieldExists('sort_order', 'crm_lead_sources')) {
            $data['sort_order'] = (int) ($payload['sort_order'] ?? 10);
        }
        if ($id > 0) {
            $this->updateTable($context, 'crm_lead_sources', $id, $data);
            return $this->findRow($context, 'crm_lead_sources', $id);
        }
        $newId = $this->insertTable($context, 'crm_lead_sources', $data);
        return $this->findRow($context, 'crm_lead_sources', $newId);
    }

    protected function saveScoringRule(array $context, array $payload, int $id): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Scoring rule name is required.');
        }
        $conditions = $payload['conditions'] ?? $payload['conditions_json'] ?? array();
        if (is_string($conditions)) {
            $decoded = json_decode($conditions, true);
            $conditions = is_array($decoded) ? $decoded : array();
        }
        $data = array(
            'name' => $name,
            'conditions_json' => json_encode($conditions),
            'points' => (int) ($payload['points'] ?? 0),
            'event_key' => (string) ($payload['event_key'] ?? ''),
            'sort_order' => (int) ($payload['sort_order'] ?? 10),
            'is_active' => isset($payload['is_active']) ? (int) (bool) $payload['is_active'] : 1,
            'updated_by' => $this->dbModel->userId($context),
        );
        if ($id > 0) {
            $this->updateTable($context, 'crm_lead_scoring_rules', $id, $data);
            return $this->findRow($context, 'crm_lead_scoring_rules', $id);
        }
        $data['created_by'] = $this->dbModel->userId($context);
        $newId = $this->insertTable($context, 'crm_lead_scoring_rules', $data);
        return $this->findRow($context, 'crm_lead_scoring_rules', $newId);
    }

    protected function saveScoringBand(array $context, array $payload, int $id): array
    {
        $key = $this->validateFieldKey((string) ($payload['band_key'] ?? $payload['key'] ?? $payload['label'] ?? 'band'), true);
        $data = array(
            'band_key' => $key,
            'label' => trim((string) ($payload['label'] ?? $key)),
            'min_score' => (int) ($payload['min_score'] ?? 0),
            'max_score' => (int) ($payload['max_score'] ?? 100),
            'sort_order' => (int) ($payload['sort_order'] ?? 10),
            'is_active' => isset($payload['is_active']) ? (int) (bool) $payload['is_active'] : 1,
        );
        if ($id > 0) {
            $this->updateTable($context, 'crm_lead_score_bands', $id, $data);
            return $this->findRow($context, 'crm_lead_score_bands', $id);
        }
        $newId = $this->insertTable($context, 'crm_lead_score_bands', $data);
        return $this->findRow($context, 'crm_lead_score_bands', $newId);
    }

    protected function saveDuplicateRule(array $context, array $payload, int $id): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Duplicate rule name is required.');
        }
        $action = strtolower(trim((string) ($payload['action'] ?? 'warn')));
        if (!in_array($action, array('warn', 'block', 'allow_with_reason', 'open_existing', 'merge'), true)) {
            $action = 'warn';
        }
        $data = array(
            'name' => $name,
            'match_on' => (string) ($payload['match_on'] ?? 'email'),
            'action' => $action,
            'sort_order' => (int) ($payload['sort_order'] ?? 10),
            'is_active' => isset($payload['is_active']) ? (int) (bool) $payload['is_active'] : 1,
            'updated_by' => $this->dbModel->userId($context),
        );
        if ($id > 0) {
            $this->updateTable($context, 'crm_lead_duplicate_rules', $id, $data);
            return $this->findRow($context, 'crm_lead_duplicate_rules', $id);
        }
        $data['created_by'] = $this->dbModel->userId($context);
        $newId = $this->insertTable($context, 'crm_lead_duplicate_rules', $data);
        return $this->findRow($context, 'crm_lead_duplicate_rules', $newId);
    }

    protected function saveConversionRule(array $context, array $payload, int $id): array
    {
        $settings = $payload['settings'] ?? $payload['settings_json'] ?? array();
        if (is_string($settings)) {
            $decoded = json_decode($settings, true);
            $settings = is_array($decoded) ? $decoded : array();
        }
        $data = array(
            'rule_key' => $this->validateFieldKey((string) ($payload['rule_key'] ?? 'default'), true),
            'label' => trim((string) ($payload['label'] ?? 'Conversion rules')),
            'settings_json' => json_encode($settings),
            'is_active' => isset($payload['is_active']) ? (int) (bool) $payload['is_active'] : 1,
            'updated_by' => $this->dbModel->userId($context),
        );
        if ($id > 0) {
            $this->updateTable($context, 'crm_lead_conversion_rules', $id, $data);
            return $this->findRow($context, 'crm_lead_conversion_rules', $id);
        }
        $data['created_by'] = $this->dbModel->userId($context);
        $newId = $this->insertTable($context, 'crm_lead_conversion_rules', $data);
        return $this->findRow($context, 'crm_lead_conversion_rules', $newId);
    }

    protected function savePipeline(array $context, array $payload, int $id): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Pipeline name is required.');
        }
        $code = $this->validateFieldKey((string) ($payload['code'] ?? $name), true);
        $data = array(
            'code' => $code,
            'name' => $name,
            'business_unit' => (string) ($payload['business_unit'] ?? ''),
            'product_service' => (string) ($payload['product_service'] ?? $payload['product'] ?? ''),
            'is_default' => !empty($payload['is_default']) ? 1 : 0,
            'is_active' => isset($payload['is_active']) ? (int) (bool) $payload['is_active'] : 1,
            'updated_by' => $this->dbModel->userId($context),
        );
        if (!empty($data['is_default'])) {
            $this->clearDefaultPipelines($context);
        }
        if ($id > 0) {
            $this->updateTable($context, 'crm_pipeline_configs', $id, $data);
            $pipeId = $id;
        } else {
            $data['created_by'] = $this->dbModel->userId($context);
            $pipeId = $this->insertTable($context, 'crm_pipeline_configs', $data);
        }
        if (isset($payload['stages']) && is_array($payload['stages'])) {
            $this->replacePipelineStages($context, $pipeId, $payload['stages']);
        }
        return $this->getPipeline($context, $pipeId);
    }

    protected function saveMandatory(array $context, array $payload, int $id): array
    {
        $data = array(
            'entity_type' => (string) ($payload['entity_type'] ?? 'opportunity'),
            'stage_key' => $this->validateFieldKey((string) ($payload['stage_key'] ?? 'stage'), true),
            'field_key' => $this->validateFieldKey((string) ($payload['field_key'] ?? ''), true),
            'label' => trim((string) ($payload['label'] ?? $payload['field_key'] ?? '')),
            'is_active' => isset($payload['is_active']) ? (int) (bool) $payload['is_active'] : 1,
        );
        if ($data['field_key'] === '') {
            throw new \InvalidArgumentException('field_key is required.');
        }
        if ($id > 0) {
            $this->updateTable($context, 'crm_mandatory_field_rules', $id, $data);
            return $this->findRow($context, 'crm_mandatory_field_rules', $id);
        }
        $newId = $this->insertTable($context, 'crm_mandatory_field_rules', $data);
        return $this->findRow($context, 'crm_mandatory_field_rules', $newId);
    }

    protected function saveView(array $context, array $payload, int $id): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('View name is required.');
        }
        $vis = strtolower(trim((string) ($payload['visibility'] ?? 'private')));
        if (!in_array($vis, array('private', 'team', 'department', 'company'), true)) {
            $vis = 'private';
        }
        $data = array(
            'entity_type' => (string) ($payload['entity_type'] ?? 'lead'),
            'name' => $name,
            'filters_json' => json_encode($payload['filters'] ?? $payload['filters_json'] ?? array()),
            'sort_json' => json_encode($payload['sort'] ?? $payload['sort_json'] ?? array()),
            'columns_json' => json_encode($payload['columns'] ?? $payload['columns_json'] ?? array()),
            'page_size' => max(10, min(200, (int) ($payload['page_size'] ?? 50))),
            'owner_user_id' => $this->dbModel->userId($context),
            'visibility' => $vis,
            'is_default' => !empty($payload['is_default']) ? 1 : 0,
        );
        if ($id > 0) {
            $this->updateTable($context, 'crm_saved_views', $id, $data);
            return $this->findRow($context, 'crm_saved_views', $id);
        }
        $newId = $this->insertTable($context, 'crm_saved_views', $data);
        return $this->findRow($context, 'crm_saved_views', $newId);
    }

    protected function saveFilter(array $context, array $payload, int $id): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Filter name is required.');
        }
        $data = array(
            'entity_type' => (string) ($payload['entity_type'] ?? 'lead'),
            'name' => $name,
            'filters_json' => json_encode($payload['filters'] ?? array()),
            'owner_user_id' => $this->dbModel->userId($context),
            'visibility' => (string) ($payload['visibility'] ?? 'private'),
        );
        if ($id > 0) {
            $this->updateTable($context, 'crm_saved_filters', $id, $data);
            return $this->findRow($context, 'crm_saved_filters', $id);
        }
        $newId = $this->insertTable($context, 'crm_saved_filters', $data);
        return $this->findRow($context, 'crm_saved_filters', $newId);
    }

    protected function listPipelines(array $context): array
    {
        $rows = $this->listRows($context, 'crm_pipeline_configs', 'id');
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->getPipeline($context, (int) $row['id']);
        }
        return $out;
    }

    public function getPipeline(array $context, int $id): array
    {
        $row = $this->findRow($context, 'crm_pipeline_configs', $id);
        if (!$row) {
            return array();
        }
        $row['stages'] = $this->stagesForConfig($id);
        return $row;
    }

    /**
     * Live crm_pipeline_stages rows are keyed by pipeline type (opportunity, lead),
     * not by crm_pipeline_configs.id. Older installs used pipeline_id.
     *
     * @return array<int,array<string,mixed>>
     */
    protected function stagesForConfig($pipelineConfigId)
    {
        if (!$this->dbModel->tableExists('crm_pipeline_stages')) {
            return array();
        }
        $db = $this->dbModel->db();
        $builder = $db->table('crm_pipeline_stages');
        if ($db->fieldExists('pipeline_id', 'crm_pipeline_stages')) {
            $builder->where('pipeline_id', (int) $pipelineConfigId);
        } elseif ($db->fieldExists('pipeline', 'crm_pipeline_stages')) {
            $builder->where('pipeline', 'opportunity');
        } else {
            return array();
        }
        $rows = $builder->orderBy('sort_order', 'ASC')->get()->getResultArray();
        foreach ($rows as &$stage) {
            if (trim((string) ($stage['name'] ?? '')) === '') {
                $stage['name'] = (string) ($stage['stage_label'] ?? $stage['stage_key'] ?? '');
            }
            if (!array_key_exists('is_active', $stage)) {
                $stage['is_active'] = 1;
            }
            if (!array_key_exists('is_terminal', $stage)) {
                $stage['is_terminal'] = (!empty($stage['is_closed']) || !empty($stage['is_won'])) ? 1 : 0;
            }
        }
        unset($stage);
        return $rows;
    }

    public function defaultOpportunityPipeline(array $context): array
    {
        $this->ensureSeeded($context);
        $this->ensureHandoffPipelineStages($context);
        $this->ensureStageReadiness($context);
        $rows = $this->listPipelines($context);
        foreach ($rows as $p) {
            if (!empty($p['is_default']) && !empty($p['is_active'])) {
                return $p;
            }
        }
        return $rows[0] ?? array();
    }

    protected function seedDefaultPipeline(array $context): void
    {
        if ($this->dbModel->tableExists('crm_pipeline_stages')
            && !$this->dbModel->db()->fieldExists('pipeline_id', 'crm_pipeline_stages')) {
            return;
        }
        $pipeId = $this->insertTable($context, 'crm_pipeline_configs', array(
            'code' => 'default_crm',
            'name' => 'Default CRM Pipeline',
            'is_default' => 1,
            'is_active' => 1,
            'created_by' => $this->dbModel->userId($context),
        ));
        $stages = array(
            array('Qualification', 'qualification', 20, 10, 0, 'open', 'in_progress'),
            array('Discovery', 'discovery', 30, 20, 0, 'open', 'in_progress'),
            array('Demo', 'demo', 40, 30, 0, 'open', 'evaluating'),
            array('Evaluation', 'evaluation', 50, 40, 0, 'open', 'evaluating'),
            array('Proposal Requested', 'proposal_requested', 60, 50, 0, 'open', 'evaluating'),
            array('Negotiation', 'negotiation', 75, 60, 0, 'open', 'evaluating'),
            array('Decision', 'decision', 90, 70, 0, 'open', 'sales_ready'),
            array('Sales Ready', 'sales_ready', 70, 74, 0, 'open', 'sales_ready'),
            array('Handed to Sales', 'handed_to_sales', 80, 77, 0, 'open', 'sales_ready'),
            array('Won', 'won', 100, 80, 1, 'won', ''),
            array('Lost', 'lost', 0, 90, 1, 'lost', ''),
        );
        foreach ($stages as $s) {
            $row = array(
                'pipeline_id' => $pipeId,
                'name' => $s[0],
                'stage_key' => $s[1],
                'probability' => $s[2],
                'sort_order' => $s[3],
                'is_terminal' => $s[4],
                'category' => $s[5],
                'is_active' => 1,
            );
            if ($this->dbModel->db()->fieldExists('readiness_state', 'crm_pipeline_stages')) {
                $row['readiness_state'] = $s[6] !== '' ? $s[6] : null;
            }
            $this->insertTable($context, 'crm_pipeline_stages', $row);
        }
    }

    /**
     * Ensure default pipelines include Sales Ready / Handed to Sales (CRM+Sales handoff stages).
     * Does not rewrite custom stage lists; only inserts missing keys.
     */
    public function ensureHandoffPipelineStages(array $context): void
    {
        if (!$this->dbModel->tableExists('crm_pipeline_configs') || !$this->dbModel->tableExists('crm_pipeline_stages')) {
            return;
        }
        $builder = $this->dbModel->db()->table('crm_pipeline_configs');
        $this->dbModel->applyTenant($builder, $context);
        $pipes = $builder->where('is_active', 1)->get()->getResultArray();
        foreach ($pipes as $pipe) {
            $pipeId = (int) ($pipe['id'] ?? 0);
            if ($pipeId <= 0) {
                continue;
            }
            if (!$this->dbModel->db()->fieldExists('pipeline_id', 'crm_pipeline_stages')) {
                continue;
            }
            $sb = $this->dbModel->db()->table('crm_pipeline_stages');
            $existing = $sb->where('pipeline_id', $pipeId)->get()->getResultArray();
            $byKey = array();
            $maxSort = 0;
            $wonSort = 80;
            foreach ($existing as $s) {
                $key = strtolower((string) ($s['stage_key'] ?? ''));
                $byKey[$key] = $s;
                $sort = (int) ($s['sort_order'] ?? 0);
                if ($sort > $maxSort) {
                    $maxSort = $sort;
                }
                if ($key === 'won' || strcasecmp((string) ($s['name'] ?? ''), 'Won') === 0) {
                    $wonSort = $sort;
                }
            }
            $needed = array(
                array('Sales Ready', 'sales_ready', 70, max(1, $wonSort - 6), 0, 'open'),
                array('Handed to Sales', 'handed_to_sales', 80, max(1, $wonSort - 3), 0, 'open'),
            );
            foreach ($needed as $s) {
                if (isset($byKey[$s[1]])) {
                    continue;
                }
                try {
                    $row = array(
                        'pipeline_id' => $pipeId,
                        'name' => $s[0],
                        'stage_key' => $s[1],
                        'probability' => $s[2],
                        'sort_order' => $s[3],
                        'is_terminal' => $s[4],
                        'category' => $s[5],
                        'is_active' => 1,
                    );
                    if ($this->dbModel->db()->fieldExists('readiness_state', 'crm_pipeline_stages')) {
                        $row['readiness_state'] = 'sales_ready';
                    }
                    $this->insertTable($context, 'crm_pipeline_stages', $row);
                } catch (\Throwable $e) {
                }
            }
        }
    }

    /**
     * Fill readiness_state on pipeline stages that have none.
     */
    public function ensureStageReadiness(array $context): void
    {
        if (!$this->dbModel->tableExists('crm_pipeline_stages')) {
            return;
        }
        if (!$this->dbModel->db()->fieldExists('readiness_state', 'crm_pipeline_stages')) {
            return;
        }
        $builder = $this->dbModel->db()->table('crm_pipeline_configs');
        $this->dbModel->applyTenant($builder, $context);
        $pipes = $builder->where('is_active', 1)->get()->getResultArray();
        foreach ($pipes as $pipe) {
            $pipeId = (int) ($pipe['id'] ?? 0);
            if ($pipeId <= 0) {
                continue;
            }
            $rows = $this->stagesForConfig($pipeId);
            foreach ($rows as $s) {
                $current = trim((string) ($s['readiness_state'] ?? ''));
                if ($current !== '') {
                    continue;
                }
                $inferred = CrmOpportunityLifecycle::inferReadinessFromStage(
                    (string) ($s['name'] ?? ''),
                    (string) ($s['stage_key'] ?? '')
                );
                try {
                    $this->dbModel->db()->table('crm_pipeline_stages')->where('id', (int) $s['id'])->update(array(
                        'readiness_state' => $inferred !== '' ? $inferred : null,
                    ));
                } catch (\Throwable $e) {
                }
            }
        }
    }

    protected function replacePipelineStages(array $context, int $pipelineId, array $stages): void
    {
        $db = $this->dbModel->db();
        if (!$db->tableExists('crm_pipeline_stages') || !$db->fieldExists('pipeline_id', 'crm_pipeline_stages')) {
            return;
        }
        $db->table('crm_pipeline_stages')->where('pipeline_id', $pipelineId)->delete();
        foreach (array_values($stages) as $i => $s) {
            if (!is_array($s)) {
                continue;
            }
            $name = trim((string) ($s['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $data = array(
                'pipeline_id' => $pipelineId,
                'stage_key' => $this->validateFieldKey((string) ($s['stage_key'] ?? $s['key'] ?? $name), true),
                'name' => $name,
                'probability' => max(0, min(100, (int) ($s['probability'] ?? 0))),
                'sort_order' => (int) ($s['sort_order'] ?? (($i + 1) * 10)),
                'is_terminal' => !empty($s['is_terminal']) ? 1 : 0,
                'category' => (string) ($s['category'] ?? 'open'),
                'allowed_next_json' => json_encode($s['allowed_next'] ?? array()),
                'mandatory_fields_json' => json_encode($s['mandatory_fields'] ?? array()),
                'is_active' => isset($s['is_active']) ? (int) (bool) $s['is_active'] : 1,
            );
            if ($this->dbModel->db()->fieldExists('readiness_state', 'crm_pipeline_stages')) {
                $ready = trim((string) ($s['readiness_state'] ?? $s['readiness'] ?? ''));
                if ($ready === '') {
                    $ready = CrmOpportunityLifecycle::inferReadinessFromStage($name, (string) ($data['stage_key'] ?? ''));
                } else {
                    $ready = CrmOpportunityLifecycle::normalizeReadiness($ready);
                }
                $data['readiness_state'] = $ready !== '' ? $ready : null;
            }
            $this->insertTable($context, 'crm_pipeline_stages', $data);
        }
    }

    protected function clearDefaultPipelines(array $context): void
    {
        if (!$this->dbModel->tableExists('crm_pipeline_configs')) {
            return;
        }
        $b = $this->dbModel->db()->table('crm_pipeline_configs');
        $this->dbModel->applyTenant($b, $context);
        $b->update(array('is_default' => 0));
    }

    protected function listSources(array $context): array
    {
        $this->ensureSourceDefaults($context);
        if (!$this->dbModel->tableExists('crm_lead_sources')) {
            return array();
        }
        $b = $this->dbModel->db()->table('crm_lead_sources');
        $this->dbModel->applyTenant($b, $context);
        $b->where('deleted_at IS NULL', null, false);
        if ($this->dbModel->db()->fieldExists('sort_order', 'crm_lead_sources')) {
            $b->orderBy('sort_order', 'ASC');
        }
        $b->orderBy('id', 'ASC');
        return $b->get()->getResultArray();
    }

    protected function ensureSourceDefaults(array $context): void
    {
        if (!$this->dbModel->tableExists('crm_lead_sources')) {
            return;
        }
        $b = $this->dbModel->db()->table('crm_lead_sources');
        $this->dbModel->applyTenant($b, $context);
        if ((int) $b->countAllResults() > 0) {
            return;
        }
        foreach ($this->defaultSources() as $i => $row) {
            try {
                $row['sort_order'] = ($i + 1) * 10;
                $this->insertTable($context, 'crm_lead_sources', $row);
            } catch (\Throwable $e) {
            }
        }
    }

    protected function sourceInUse(array $context, array $row): bool
    {
        if (!$this->dbModel->tableExists('sales_leads')) {
            return false;
        }
        $name = (string) ($row['name'] ?? '');
        $code = (string) ($row['code'] ?? '');
        $b = $this->dbModel->db()->table('sales_leads');
        $this->dbModel->applyTenant($b, $context);
        $b->groupStart();
        if ($name !== '') {
            $b->where('source', $name);
        }
        if ($code !== '') {
            $b->orWhere('source', $code);
        }
        if ($this->dbModel->db()->fieldExists('source_id', 'sales_leads') && !empty($row['id'])) {
            $b->orWhere('source_id', (int) $row['id']);
        }
        $b->groupEnd();
        return (int) $b->countAllResults() > 0;
    }

    protected function syncQualificationSettings(array $context): void
    {
        try {
            $params = $this->listRows($context, 'crm_lead_parameters', 'sort_order', true);
            $criteria = array();
            foreach ($params as $p) {
                $criteria[] = array(
                    'key' => (string) $p['param_key'],
                    'label' => (string) $p['label'],
                    'weight' => (int) ($p['weight'] ?? 10),
                    'mandatory' => !empty($p['required_for_qualification']),
                    'type' => (string) ($p['param_type'] ?? 'boolean'),
                    'question' => (string) ($p['question'] ?? ''),
                );
            }
            if (!$criteria) {
                return;
            }
            $model = new \App\Models\Crm\CrmSettingsModel();
            $current = $model->getSection($context, 'qualification');
            $current['qualificationCriteria'] = $criteria;
            if (!isset($current['qualThreshold'])) {
                $current['qualThreshold'] = 70;
            }
            $model->saveSection($context, 'qualification', $current);
        } catch (\Throwable $e) {
        }
    }

    protected function listVisibleViews(array $context): array
    {
        $rows = $this->listRows($context, 'crm_saved_views', 'id');
        $uid = $this->dbModel->userId($context);
        $out = array();
        foreach ($rows as $row) {
            $vis = strtolower((string) ($row['visibility'] ?? 'private'));
            $owner = (int) ($row['owner_user_id'] ?? 0);
            if ($vis === 'private' && $owner > 0 && $owner !== $uid) {
                continue;
            }
            $out[] = $row;
        }
        return $out;
    }

    protected function listVisibleFilters(array $context): array
    {
        return $this->listVisibleViewsFrom($context, 'crm_saved_filters');
    }

    protected function listVisibleViewsFrom(array $context, string $table): array
    {
        $rows = $this->listRows($context, $table, 'id');
        $uid = $this->dbModel->userId($context);
        $out = array();
        foreach ($rows as $row) {
            $vis = strtolower((string) ($row['visibility'] ?? 'private'));
            $owner = (int) ($row['owner_user_id'] ?? 0);
            if ($vis === 'private' && $owner > 0 && $owner !== $uid) {
                continue;
            }
            $out[] = $row;
        }
        return $out;
    }

    protected function listRows(array $context, string $table, string $orderCol, bool $activeOnly = false): array
    {
        if (!$this->dbModel->tableExists($table)) {
            return array();
        }
        $b = $this->dbModel->db()->table($table);
        $this->dbModel->applyTenant($b, $context);
        if ($this->dbModel->db()->fieldExists('deleted_at', $table)) {
            $b->where('deleted_at IS NULL', null, false);
        }
        if ($activeOnly && $this->dbModel->db()->fieldExists('is_active', $table)) {
            $b->where('is_active', 1);
        }
        if ($this->dbModel->db()->fieldExists($orderCol, $table)) {
            $b->orderBy($orderCol, 'ASC');
        } else {
            $b->orderBy('id', 'ASC');
        }
        return $b->get()->getResultArray();
    }

    protected function findRow(array $context, string $table, int $id): ?array
    {
        if ($id <= 0 || !$this->dbModel->tableExists($table)) {
            return null;
        }
        $b = $this->dbModel->db()->table($table);
        $this->dbModel->applyTenant($b, $context);
        $b->where('id', $id);
        $row = $b->get()->getRowArray();
        return $row ?: null;
    }

    protected function insertTable(array $context, string $table, array $data): int
    {
        $data['company_id'] = $this->dbModel->companyId($context);
        $data['brand_id'] = $this->dbModel->brandId($context);
        if (!isset($data['created_at'])) {
            $data['created_at'] = date('Y-m-d H:i:s');
        }
        $this->dbModel->db()->table($table)->insert($data);
        return (int) $this->dbModel->db()->insertID();
    }

    protected function updateTable(array $context, string $table, int $id, array $data): void
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        $b = $this->dbModel->db()->table($table);
        $this->dbModel->applyTenant($b, $context);
        $b->where('id', $id)->update($data);
    }

    protected function keyExists(array $context, string $table, string $column, string $key, int $exceptId): bool
    {
        $b = $this->dbModel->db()->table($table);
        $this->dbModel->applyTenant($b, $context);
        $b->where($column, $key);
        if ($exceptId > 0) {
            $b->where('id !=', $exceptId);
        }
        return (int) $b->countAllResults() > 0;
    }

    protected function encodeOptions($options): ?string
    {
        if ($options === null || $options === '') {
            return null;
        }
        if (is_string($options)) {
            $lines = preg_split('/\r\n|\r|\n/', $options);
            $arr = array();
            foreach ($lines as $line) {
                $line = trim((string) $line);
                if ($line !== '') {
                    $arr[] = $line;
                }
            }
            return json_encode($arr);
        }
        return json_encode(array_values((array) $options));
    }

    protected function tableForResource(string $resource): string
    {
        $map = array(
            'lead-fields' => 'crm_lead_fields',
            'lead-parameters' => 'crm_lead_parameters',
            'lead-statuses' => 'crm_lead_statuses',
            'lead-sources' => 'crm_lead_sources',
            'scoring-rules' => 'crm_lead_scoring_rules',
            'scoring-bands' => 'crm_lead_score_bands',
            'duplicate-rules' => 'crm_lead_duplicate_rules',
            'conversion-rules' => 'crm_lead_conversion_rules',
            'pipelines' => 'crm_pipeline_configs',
            'mandatory-fields' => 'crm_mandatory_field_rules',
            'saved-views' => 'crm_saved_views',
            'saved-filters' => 'crm_saved_filters',
        );
        if (!isset($map[$resource])) {
            throw new \InvalidArgumentException('Unknown resource.');
        }
        return $map[$resource];
    }

    protected function defaultFields(): array
    {
        $sys = function ($key, $label, $type, $maps, $list, $search, $filter) {
            return array(
                'field_key' => $key, 'label' => $label, 'field_type' => $type, 'maps_to' => $maps,
                'is_system' => 1, 'is_required' => in_array($key, array('name', 'company_name', 'phone'), true) ? 1 : 0,
                'is_filterable' => $filter, 'visible_list' => $list, 'visible_detail' => 1,
                'visible_reports' => 1, 'is_searchable' => $search, 'is_active' => 1,
            );
        };
        $fields = array(
            $sys('lead_no', 'Lead ID', 'text', 'lead_no', 1, 1, 0),
            $sys('name', 'Name', 'text', 'name', 1, 1, 0),
            $sys('company_name', 'Company', 'text', 'company_name', 1, 1, 1),
            $sys('phone', 'Phone', 'phone', 'phone', 1, 1, 0),
            $sys('email', 'Email', 'email', 'email', 1, 1, 1),
            $sys('industry', 'Industry', 'dropdown', 'industry', 1, 0, 1),
            $sys('source', 'Source', 'dropdown', 'source', 1, 1, 1),
            $sys('status', 'Status', 'dropdown', 'status', 1, 0, 1),
            $sys('score', 'Score', 'integer', 'score', 1, 0, 1),
            $sys('estimated_value', 'Budget', 'currency', 'estimated_value', 1, 0, 1),
            $sys('owner_user_id', 'Owner', 'integer', 'owner_user_id', 1, 0, 1),
            $sys('expected_purchase_date', 'Expected Purchase Date', 'date', 'expected_purchase_date', 0, 0, 1),
            $sys('territory', 'Territory', 'text', 'territory', 0, 0, 1),
            $sys('gstin', 'GST / Tax ID', 'text', 'gstin', 0, 1, 1),
        );
        $fields[5]['options_json'] = json_encode(array('Manufacturing', 'Healthcare', 'IT', 'Retail', 'Other'));
        return $fields;
    }

    protected function defaultParameters(): array
    {
        return array(
            array('param_key' => 'budget', 'label' => 'Budget', 'question' => 'Budget confirmed?', 'param_type' => 'boolean', 'weight' => 20, 'required_for_qualification' => 1, 'is_active' => 1),
            array('param_key' => 'authority', 'label' => 'Authority', 'question' => 'Decision maker identified?', 'param_type' => 'boolean', 'weight' => 20, 'required_for_qualification' => 1, 'is_active' => 1),
            array('param_key' => 'need', 'label' => 'Need', 'question' => 'Requirement clearly defined?', 'param_type' => 'boolean', 'weight' => 20, 'required_for_qualification' => 1, 'is_active' => 1),
            array('param_key' => 'timeline', 'label' => 'Timeline', 'question' => 'Purchase within 30 days?', 'param_type' => 'boolean', 'weight' => 15, 'required_for_qualification' => 0, 'is_active' => 1),
            array('param_key' => 'fit', 'label' => 'Fit', 'question' => 'Product / service fit?', 'param_type' => 'boolean', 'weight' => 15, 'required_for_qualification' => 0, 'is_active' => 1),
            array('param_key' => 'engagement', 'label' => 'Engagement', 'question' => 'Meeting / demo completed?', 'param_type' => 'boolean', 'weight' => 10, 'required_for_qualification' => 0, 'is_active' => 1),
        );
    }

    protected function defaultStatuses(): array
    {
        $chain = array('new', 'assigned', 'attempting_contact', 'contacted', 'follow_up_required', 'qualified', 'nurture', 'unqualified', 'converted', 'lost');
        $names = array('New', 'Assigned', 'Attempting Contact', 'Contacted', 'Follow-up Required', 'Qualified', 'Nurture', 'Unqualified', 'Converted', 'Lost');
        $terminal = array('unqualified' => 1, 'converted' => 1, 'lost' => 1, 'nurture' => 0);
        $out = array();
        foreach ($names as $i => $name) {
            $key = $chain[$i];
            $next = array();
            if ($i + 1 < count($chain) && empty($terminal[$key])) {
                $next[] = $chain[$i + 1];
            }
            $out[] = array(
                'status_key' => $key,
                'name' => $name,
                'color' => '',
                'is_terminal' => !empty($terminal[$key]) ? 1 : 0,
                'allowed_next_json' => json_encode($next),
                'is_active' => 1,
            );
        }
        return $out;
    }

    protected function defaultSources(): array
    {
        $list = array(
            array('website', 'Website', 'Organic'),
            array('linkedin', 'LinkedIn', 'Social'),
            array('google_search', 'Google/Search', 'Organic'),
            array('meta', 'Meta/Facebook/Instagram', 'Meta'),
            array('whatsapp', 'WhatsApp', 'Messaging'),
            array('email', 'Email', 'Organic'),
            array('cold_call', 'Cold Call', 'Outbound'),
            array('referral', 'Referral', 'Organic'),
            array('existing_customer', 'Existing Customer', 'Organic'),
            array('trade_show', 'Trade Show', 'Event'),
            array('partner', 'Partner', 'Channel'),
            array('industry_directory', 'Industry Directory', 'Organic'),
            array('marketplace', 'Marketplace', 'Marketplace'),
            array('imported', 'Imported Database', 'Import'),
            array('manual', 'Manual Entry', 'Organic'),
            array('api', 'API/Integration', 'Integration'),
        );
        $out = array();
        foreach ($list as $s) {
            $out[] = array('code' => $s[0], 'name' => $s[1], 'channel_group' => $s[2], 'is_active' => 1);
        }
        return $out;
    }

    protected function defaultScoringRules(): array
    {
        return array(
            array('name' => 'Budget confirmed', 'event_key' => 'param.budget', 'points' => 20, 'conditions_json' => json_encode(array('field' => 'qualification.budget', 'op' => 'is_true')), 'is_active' => 1),
            array('name' => 'Decision maker identified', 'event_key' => 'param.authority', 'points' => 20, 'conditions_json' => json_encode(array('field' => 'qualification.authority', 'op' => 'is_true')), 'is_active' => 1),
            array('name' => 'Requirement defined', 'event_key' => 'param.need', 'points' => 20, 'conditions_json' => json_encode(array('field' => 'qualification.need', 'op' => 'is_true')), 'is_active' => 1),
            array('name' => 'Purchase within 30 days', 'event_key' => 'param.timeline', 'points' => 20, 'conditions_json' => json_encode(array('field' => 'qualification.timeline', 'op' => 'is_true')), 'is_active' => 1),
            array('name' => 'Meeting/demo completed', 'event_key' => 'param.engagement', 'points' => 10, 'conditions_json' => json_encode(array('field' => 'qualification.engagement', 'op' => 'is_true')), 'is_active' => 1),
            array('name' => 'Existing customer', 'event_key' => 'source.existing_customer', 'points' => 10, 'conditions_json' => json_encode(array('field' => 'source', 'op' => 'equals', 'value' => 'Existing Customer')), 'is_active' => 1),
            array('name' => 'No activity 30 days', 'event_key' => 'inactivity.30', 'points' => -15, 'conditions_json' => json_encode(array('field' => 'last_activity_at', 'op' => 'older_than_days', 'value' => 30)), 'is_active' => 1),
        );
    }

    protected function defaultScoringBands(): array
    {
        return array(
            array('band_key' => 'cold', 'label' => 'Cold', 'min_score' => 0, 'max_score' => 30, 'is_active' => 1),
            array('band_key' => 'warm', 'label' => 'Warm', 'min_score' => 31, 'max_score' => 60, 'is_active' => 1),
            array('band_key' => 'qualified', 'label' => 'Qualified', 'min_score' => 61, 'max_score' => 80, 'is_active' => 1),
            array('band_key' => 'hot', 'label' => 'Hot', 'min_score' => 81, 'max_score' => 100, 'is_active' => 1),
        );
    }

    protected function defaultDuplicateRules(): array
    {
        return array(
            array('name' => 'Email', 'match_on' => 'email', 'action' => 'warn', 'is_active' => 1),
            array('name' => 'Phone', 'match_on' => 'phone', 'action' => 'warn', 'is_active' => 1),
            array('name' => 'Company + Contact', 'match_on' => 'company_contact', 'action' => 'warn', 'is_active' => 1),
            array('name' => 'Company domain', 'match_on' => 'domain', 'action' => 'warn', 'is_active' => 1),
            array('name' => 'GST / Tax ID', 'match_on' => 'gstin', 'action' => 'block', 'is_active' => 1),
        );
    }

    protected function defaultSavedViews(): array
    {
        $mk = function ($name, $filters) {
            return array(
                'entity_type' => 'lead',
                'name' => $name,
                'filters_json' => json_encode($filters),
                'sort_json' => json_encode(array('field' => 'id', 'dir' => 'desc')),
                'columns_json' => json_encode(array()),
                'page_size' => 50,
                'visibility' => 'company',
                'is_default' => $name === 'All Leads' ? 1 : 0,
            );
        };
        return array(
            $mk('All Leads', array()),
            $mk('My Leads', array('op' => 'AND', 'conditions' => array(array('field' => 'owner_user_id', 'op' => 'equals', 'value' => 'me')))),
            $mk('Hot Leads', array('op' => 'AND', 'conditions' => array(array('field' => 'score', 'op' => '>=', 'value' => 81)))),
            $mk('Qualified Leads', array('op' => 'AND', 'conditions' => array(array('field' => 'status', 'op' => 'equals', 'value' => 'Qualified')))),
            $mk('New Leads Today', array('op' => 'AND', 'conditions' => array(array('field' => 'created_at', 'op' => 'today')))),
            $mk('Follow-ups Due', array('op' => 'AND', 'conditions' => array(array('field' => 'next_follow_up_at', 'op' => 'today')))),
        );
    }
}
