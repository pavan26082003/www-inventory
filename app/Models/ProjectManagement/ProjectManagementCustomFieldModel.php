<?php

namespace App\Models\ProjectManagement;

use RuntimeException;

/**
 * Phase 14G database-backed custom-field domain.
 *
 * This model owns field definitions/options/value validation and persistence.
 * Authorization remains with the PMS orchestration/controller layer so project
 * membership rules continue to use the canonical ProjectManagementModel.
 *
 * PHP 7.4 compatible.
 */
class ProjectManagementCustomFieldModel extends ProjectManagementBaseModel
{
    private const ENTITY_PROJECT = 'project';
    private const ENTITY_WORK_ITEM = 'work_item';

    private const FIELD_TYPES = array(
        'text', 'textarea', 'number', 'decimal', 'date', 'datetime', 'boolean',
        'select', 'multi_select', 'user', 'team', 'url', 'email'
    );

    public function assertSchemaReady(): void
    {
        $required = array(
            'pm_custom_field_definitions' => array('id','brand_id','project_id','entity_type','field_key','label','field_type','is_required','default_value_json','sort_order','is_active','archived_at'),
            'pm_custom_field_options' => array('id','brand_id','field_id','option_value','option_label','sort_order','is_active'),
            'pm_custom_field_values' => array('id','brand_id','project_id','field_id','entity_type','entity_id','value_json','updated_by_id'),
        );

        foreach ($required as $table => $columns) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException('Custom Fields schema is incomplete. Install PMS_Phase14G_Custom_Fields_Patch.sql. Missing table: ' . $table . '.');
            }
            foreach ($columns as $column) {
                if (!$this->columnExists($table, $column)) {
                    throw new RuntimeException('Custom Fields schema is incomplete. Install PMS_Phase14G_Custom_Fields_Patch.sql. Missing column: ' . $table . '.' . $column . '.');
                }
            }
        }
    }

    public function listDefinitions(int $brandId, string $entityType = '', int $projectId = 0, bool $includeArchived = false, bool $includeGlobal = true): array
    {
        $this->assertSchemaReady();
        $brandId = max(0, $brandId);
        if ($brandId <= 0) return array();

        $entityType = $entityType !== '' ? $this->normalizeEntityType($entityType) : '';
        $where = array('d.brand_id = ?');
        $params = array($brandId);
        if ($entityType !== '') {
            $where[] = 'd.entity_type = ?';
            $params[] = $entityType;
        }
        if ($projectId > 0) {
            if ($includeGlobal) {
                $where[] = 'd.project_id IN (0, ?)';
                $params[] = $projectId;
            } else {
                $where[] = 'd.project_id = ?';
                $params[] = $projectId;
            }
        } else {
            $where[] = 'd.project_id = 0';
        }
        if (!$includeArchived) $where[] = 'd.is_active = 1';

        $rows = $this->fetchAll(
            'SELECT d.* FROM pm_custom_field_definitions d WHERE ' . implode(' AND ', $where) .
            ' ORDER BY d.project_id ASC, d.sort_order ASC, d.label ASC, d.id ASC',
            $params
        );

        $optionsByField = $this->optionsForDefinitions($brandId, $rows, $includeArchived);
        $out = array();
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            $out[] = $this->normalizeDefinition($row, $optionsByField[$id] ?? array());
        }
        return $out;
    }

    public function getEntityContext(int $brandId, string $entityType, int $entityId, int $projectId): array
    {
        $this->assertSchemaReady();
        $entityType = $this->normalizeEntityType($entityType);
        $entityId = max(0, $entityId);
        $projectId = max(0, $projectId);
        if ($entityId <= 0 || $projectId <= 0) return array('fields'=>array(), 'values'=>array(), 'lookup'=>$this->lookupData($brandId));

        $activeDefinitions = $this->listDefinitions($brandId, $entityType, $projectId, false, true);
        $valueRows = $this->fetchAll(
            'SELECT v.field_id,v.value_json,d.* FROM pm_custom_field_values v INNER JOIN pm_custom_field_definitions d ON d.id=v.field_id AND d.brand_id=v.brand_id '
            . 'WHERE v.brand_id=? AND v.project_id=? AND v.entity_type=? AND v.entity_id=? ORDER BY d.sort_order ASC,d.label ASC,d.id ASC',
            array($brandId, $projectId, $entityType, $entityId)
        );

        $activeIds = array();
        foreach ($activeDefinitions as $definition) $activeIds[(int) ($definition['id'] ?? 0)] = true;
        $archivedRows = array();
        foreach ($valueRows as $row) {
            $fieldId = (int) ($row['field_id'] ?? 0);
            if ($fieldId > 0 && !isset($activeIds[$fieldId])) $archivedRows[$fieldId] = $row;
        }
        if (!empty($archivedRows)) {
            $options = $this->optionsForDefinitions($brandId, array_values($archivedRows), true);
            foreach ($archivedRows as $fieldId => $row) {
                $definition = $this->normalizeDefinition($row, $options[$fieldId] ?? array());
                $definition['archived'] = 1;
                $definition['read_only'] = 1;
                $activeDefinitions[] = $definition;
            }
        }

        $values = array();
        foreach ($valueRows as $row) {
            $fieldId = (int) ($row['field_id'] ?? 0);
            if ($fieldId <= 0) continue;
            $values[(string) $fieldId] = $this->decodeStoredValue($row['value_json'] ?? null);
        }
        foreach ($activeDefinitions as &$definition) {
            $fieldId = (int) ($definition['id'] ?? 0);
            $value = array_key_exists((string) $fieldId, $values)
                ? $values[(string) $fieldId]
                : $this->decodeStoredValue($definition['default_value_json'] ?? null);
            $definition['value'] = $value;
            $definition['has_value'] = $this->isEmptyValue($value) ? 0 : 1;
        }
        unset($definition);

        usort($activeDefinitions, function (array $a, array $b): int {
            $scopeCmp = ((int) ($a['project_id'] ?? 0)) <=> ((int) ($b['project_id'] ?? 0));
            if ($scopeCmp !== 0) return $scopeCmp;
            $sortCmp = ((int) ($a['sort_order'] ?? 100)) <=> ((int) ($b['sort_order'] ?? 100));
            if ($sortCmp !== 0) return $sortCmp;
            return strcasecmp((string) ($a['label'] ?? ''), (string) ($b['label'] ?? ''));
        });

        return array('fields'=>$activeDefinitions, 'values'=>$values, 'lookup'=>$this->lookupData($brandId));
    }

    public function createDefinition(int $brandId, int $projectId, array $input, int $actorId, string $actorName = 'ERP User'): array
    {
        $this->assertSchemaReady();
        $normalized = $this->normalizeDefinitionInput($brandId, $projectId, $input, 0);
        if (empty($normalized['success'])) return $normalized;
        $data = $normalized['data'];
        $options = $data['options'];
        unset($data['options']);
        $data['created_by_id'] = $actorId > 0 ? $actorId : null;
        $data['updated_by_id'] = $actorId > 0 ? $actorId : null;
        $data['created_at'] = $this->now();

        $this->beginTransaction();
        try {
            $fieldId = $this->insertRow('pm_custom_field_definitions', $data);
            if ($fieldId <= 0) throw new RuntimeException('Unable to create custom field.');
            $this->syncOptions($brandId, $fieldId, $options);
            $this->logActivity($brandId, $projectId, 'custom_field', $fieldId, 'custom_field_created', 'Custom field created: ' . $data['label'], $actorId, $actorName, array('entity_type'=>$data['entity_type'],'field_key'=>$data['field_key'],'field_type'=>$data['field_type']));
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            return $this->fail($e->getMessage() !== '' ? $e->getMessage() : 'Unable to create custom field.');
        }
        return $this->ok(array('field'=>$this->definitionById($brandId, $fieldId, true)), 'Custom field created.');
    }

    public function updateDefinition(int $brandId, int $fieldId, array $input, int $actorId, string $actorName = 'ERP User'): array
    {
        $this->assertSchemaReady();
        $existing = $this->fetchOne('SELECT * FROM pm_custom_field_definitions WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $fieldId));
        if (empty($existing)) return $this->fail('Custom field not found.');
        if (empty($existing['is_active'])) return $this->fail('Archived custom fields are read-only.');
        $requestedType = strtolower(trim((string) ($input['field_type'] ?? $input['type'] ?? $existing['field_type'] ?? 'text')));
        if ($requestedType !== strtolower((string) ($existing['field_type'] ?? 'text'))) {
            return $this->fail('Custom field type cannot be changed after creation. Archive this field and create a new definition instead.');
        }

        $normalized = $this->normalizeDefinitionInput($brandId, (int) ($existing['project_id'] ?? 0), array_merge($existing, $input), $fieldId);
        if (empty($normalized['success'])) return $normalized;
        $data = $normalized['data'];
        $options = $data['options'];
        $optionGuard = $this->validateStoredSelectValuesRemainAvailable($brandId, $fieldId, (string) ($existing['field_type'] ?? 'text'), $options);
        if (empty($optionGuard['success'])) return $optionGuard;
        unset($data['options'], $data['brand_id'], $data['project_id'], $data['entity_type'], $data['field_key']);
        $data['updated_by_id'] = $actorId > 0 ? $actorId : null;
        $data['updated_at'] = $this->now();

        $this->beginTransaction();
        try {
            if (!$this->updateRows('pm_custom_field_definitions', $data, array('brand_id'=>$brandId,'id'=>$fieldId))) throw new RuntimeException('Unable to update custom field.');
            $this->syncOptions($brandId, $fieldId, $options);
            $this->logActivity($brandId, (int) ($existing['project_id'] ?? 0), 'custom_field', $fieldId, 'custom_field_updated', 'Custom field updated: ' . ($data['label'] ?? $existing['label']), $actorId, $actorName, array('field_key'=>$existing['field_key'] ?? ''));
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            return $this->fail($e->getMessage() !== '' ? $e->getMessage() : 'Unable to update custom field.');
        }
        return $this->ok(array('field'=>$this->definitionById($brandId, $fieldId, true)), 'Custom field updated.');
    }

    public function archiveDefinition(int $brandId, int $fieldId, int $actorId, string $actorName = 'ERP User'): array
    {
        $this->assertSchemaReady();
        $existing = $this->fetchOne('SELECT * FROM pm_custom_field_definitions WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $fieldId));
        if (empty($existing)) return $this->fail('Custom field not found.');
        if (empty($existing['is_active'])) return $this->ok(array('field_id'=>$fieldId), 'Custom field is already archived.');
        $ok = $this->updateRows('pm_custom_field_definitions', array('is_active'=>0,'archived_at'=>$this->now(),'updated_by_id'=>$actorId > 0 ? $actorId : null,'updated_at'=>$this->now()), array('brand_id'=>$brandId,'id'=>$fieldId));
        if (!$ok) return $this->fail('Unable to archive custom field.');
        $this->logActivity($brandId, (int) ($existing['project_id'] ?? 0), 'custom_field', $fieldId, 'custom_field_archived', 'Custom field archived: ' . (string) ($existing['label'] ?? 'Custom field'), $actorId, $actorName, array('field_key'=>$existing['field_key'] ?? ''));
        return $this->ok(array('field_id'=>$fieldId), 'Custom field archived. Existing values were preserved.');
    }

    /**
     * Validate incoming values and merge them with existing entity values.
     * Returned values are keyed by field id and are ready for saveEntityValues().
     */
    public function validateEntityValues(int $brandId, string $entityType, int $projectId, array $incoming, int $entityId = 0, bool $applyDefaults = false): array
    {
        $this->assertSchemaReady();
        $entityType = $this->normalizeEntityType($entityType);
        $definitions = $this->listDefinitions($brandId, $entityType, $projectId, false, true);
        $byId = array();
        $byKey = array();
        foreach ($definitions as $definition) {
            $id = (int) ($definition['id'] ?? 0);
            if ($id <= 0) continue;
            $byId[$id] = $definition;
            $byKey[strtolower((string) ($definition['field_key'] ?? ''))] = $id;
        }

        $combined = array();
        if ($entityId > 0) {
            $existingRows = $this->fetchAll('SELECT field_id,value_json FROM pm_custom_field_values WHERE brand_id=? AND project_id=? AND entity_type=? AND entity_id=?', array($brandId,$projectId,$entityType,$entityId));
            foreach ($existingRows as $row) $combined[(int) ($row['field_id'] ?? 0)] = $this->decodeStoredValue($row['value_json'] ?? null);
        }

        foreach ($incoming as $key => $value) {
            $fieldId = is_numeric($key) ? (int) $key : (int) ($byKey[strtolower(trim((string) $key))] ?? 0);
            if ($fieldId <= 0 || !isset($byId[$fieldId])) return $this->fail('Unknown or unavailable custom field: ' . (string) $key . '.');
            $combined[$fieldId] = $value;
        }

        $normalizedValues = array();
        foreach ($byId as $fieldId => $definition) {
            $hasIncoming = array_key_exists($fieldId, $combined);
            $value = $hasIncoming ? $combined[$fieldId] : null;
            if (!$hasIncoming && $applyDefaults) $value = $this->decodeStoredValue($definition['default_value_json'] ?? null);
            $valueResult = $this->normalizeFieldValue($brandId, $definition, $value);
            if (empty($valueResult['success'])) return $valueResult;
            $normalized = $valueResult['data']['value'] ?? null;
            if (!empty($definition['is_required']) && $this->isEmptyValue($normalized)) {
                return $this->fail((string) ($definition['label'] ?? 'Custom field') . ' is required.');
            }
            if ($hasIncoming || $applyDefaults || !$this->isEmptyValue($normalized)) $normalizedValues[$fieldId] = $normalized;
        }

        return $this->ok(array('values'=>$normalizedValues,'definitions'=>$definitions), 'Custom field values are valid.');
    }

    public function saveEntityValues(int $brandId, string $entityType, int $entityId, int $projectId, array $valuesByFieldId, int $actorId, string $actorName = 'ERP User'): array
    {
        $this->assertSchemaReady();
        $entityType = $this->normalizeEntityType($entityType);
        if ($entityId <= 0 || $projectId <= 0) return $this->fail('A saved project/entity is required for custom field values.');

        $changed = array();
        foreach ($valuesByFieldId as $fieldId => $value) {
            $fieldId = (int) $fieldId;
            if ($fieldId <= 0) continue;
            $existing = $this->fetchOne('SELECT id,value_json FROM pm_custom_field_values WHERE brand_id=? AND field_id=? AND entity_type=? AND entity_id=? LIMIT 1', array($brandId,$fieldId,$entityType,$entityId));
            $json = $this->encodeStoredValue($value);
            if (!empty($existing)) {
                if ((string) ($existing['value_json'] ?? '') === $json) continue;
                $ok = $this->updateRows('pm_custom_field_values', array('project_id'=>$projectId,'value_json'=>$json,'updated_by_id'=>$actorId > 0 ? $actorId : null,'updated_at'=>$this->now()), array('brand_id'=>$brandId,'id'=>(int) $existing['id']));
                if (!$ok) return $this->fail('Unable to update custom field value.');
            } else {
                $id = $this->insertRow('pm_custom_field_values', array('brand_id'=>$brandId,'project_id'=>$projectId,'field_id'=>$fieldId,'entity_type'=>$entityType,'entity_id'=>$entityId,'value_json'=>$json,'updated_by_id'=>$actorId > 0 ? $actorId : null,'created_at'=>$this->now()));
                if ($id <= 0) return $this->fail('Unable to save custom field value.');
            }
            $changed[] = $fieldId;
        }

        if (!empty($changed)) {
            $this->logActivity($brandId, $projectId, $entityType, $entityId, 'custom_fields_updated', 'Custom field values updated.', $actorId, $actorName, array('field_ids'=>$changed));
        }
        return $this->ok(array('changed_field_ids'=>$changed), 'Custom field values saved.');
    }

    public function lookupData(int $brandId): array
    {
        $users = array();
        if ($this->tableExists($this->tableName('people'))) {
            $rows = $this->fetchAll("SELECT id,erp_user_id,display_name,work_email,department_name,designation_name FROM " . $this->tableName('people') . " WHERE brand_id=? AND status='active' AND erp_user_id IS NOT NULL ORDER BY display_name ASC LIMIT 500", array($brandId));
            foreach ($rows as $row) {
                $userId = (int) ($row['erp_user_id'] ?? 0);
                if ($userId <= 0) continue;
                $users[] = array('id'=>$userId,'people_id'=>(int)($row['id']??0),'label'=>(string)($row['display_name']??'ERP User'),'email'=>(string)($row['work_email']??''),'department'=>(string)($row['department_name']??''),'designation'=>(string)($row['designation_name']??''));
            }
        }
        $teams = array();
        if ($this->tableExists($this->tableName('teams'))) {
            $rows = $this->fetchAll("SELECT id,team_code,team_name FROM " . $this->tableName('teams') . " WHERE brand_id=? AND status='active' ORDER BY team_name ASC LIMIT 500", array($brandId));
            foreach ($rows as $row) $teams[] = array('id'=>(int)($row['id']??0),'label'=>(string)($row['team_name']??'Team'),'code'=>(string)($row['team_code']??''));
        }
        return array('users'=>$users,'teams'=>$teams);
    }

    public function definitionById(int $brandId, int $fieldId, bool $includeArchived = false): array
    {
        $this->assertSchemaReady();
        $row = $this->fetchOne('SELECT * FROM pm_custom_field_definitions WHERE brand_id=? AND id=?' . ($includeArchived ? '' : ' AND is_active=1') . ' LIMIT 1', array($brandId,$fieldId));
        if (empty($row)) return array();
        $options = $this->optionsForDefinitions($brandId, array($row), $includeArchived);
        return $this->normalizeDefinition($row, $options[$fieldId] ?? array());
    }

    private function normalizeDefinitionInput(int $brandId, int $projectId, array $input, int $excludeFieldId): array
    {
        $entityType = $this->normalizeEntityType((string) ($input['entity_type'] ?? ''));
        $label = trim((string) ($input['label'] ?? ''));
        if ($label === '' || (function_exists('mb_strlen') ? mb_strlen($label) : strlen($label)) > 120) return $this->fail('Custom field label is required and must be 120 characters or fewer.');
        $fieldKey = strtolower(trim((string) ($input['field_key'] ?? $input['key'] ?? '')));
        if ($fieldKey === '') $fieldKey = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $label));
        $fieldKey = trim(preg_replace('/[^a-z0-9_]+/', '_', $fieldKey), '_');
        if ($fieldKey === '' || strlen($fieldKey) > 80 || !preg_match('/^[a-z][a-z0-9_]*$/', $fieldKey)) return $this->fail('Custom field key must start with a letter and contain only lowercase letters, numbers and underscores.');
        $fieldType = strtolower(trim((string) ($input['field_type'] ?? $input['type'] ?? 'text')));
        if (!in_array($fieldType, self::FIELD_TYPES, true)) return $this->fail('Unsupported custom field type.');

        $duplicate = $this->fetchOne('SELECT id FROM pm_custom_field_definitions WHERE brand_id=? AND project_id=? AND entity_type=? AND field_key=? AND id<>? LIMIT 1', array($brandId,max(0,$projectId),$entityType,$fieldKey,$excludeFieldId));
        if (!empty($duplicate)) return $this->fail('Custom field key already exists for this entity type. Use a unique key.');

        $options = $this->normalizeOptions($input['options'] ?? array());
        if (in_array($fieldType, array('select','multi_select'), true) && empty($options)) return $this->fail('Select custom fields require at least one option.');
        if (!in_array($fieldType, array('select','multi_select'), true)) $options = array();

        $definitionForDefault = array('field_type'=>$fieldType,'label'=>$label,'options'=>$options);
        $defaultValue = array_key_exists('default_value', $input) ? $input['default_value'] : $this->decodeStoredValue($input['default_value_json'] ?? null);
        $defaultResult = $this->normalizeFieldValue($brandId, $definitionForDefault, $defaultValue);
        if (empty($defaultResult['success'])) return $this->fail('Default value: ' . (string) ($defaultResult['message'] ?? 'Invalid value.'));

        return $this->ok(array(
            'brand_id'=>$brandId,
            'project_id'=>max(0,$projectId),
            'entity_type'=>$entityType,
            'field_key'=>$fieldKey,
            'label'=>$label,
            'field_type'=>$fieldType,
            'help_text'=>$this->truncateNullable($input['help_text'] ?? '', 255),
            'is_required'=>!empty($input['is_required']) || !empty($input['required']) ? 1 : 0,
            'default_value_json'=>$this->encodeStoredValue($defaultResult['data']['value'] ?? null),
            'sort_order'=>max(0,min(10000,(int)($input['sort_order'] ?? 100))),
            'is_active'=>1,
            'options'=>$options,
        ), 'Custom field definition is valid.');
    }

    private function normalizeFieldValue(int $brandId, array $definition, $value): array
    {
        $type = strtolower((string) ($definition['field_type'] ?? 'text'));
        $label = (string) ($definition['label'] ?? 'Custom field');
        if ($this->isEmptyValue($value)) return $this->ok(array('value'=>null), 'Empty value.');

        if ($type === 'text') {
            $value = trim((string) $value);
            if ((function_exists('mb_strlen') ? mb_strlen($value) : strlen($value)) > 500) return $this->fail($label . ' cannot exceed 500 characters.');
            return $this->ok(array('value'=>$value));
        }
        if ($type === 'textarea') {
            $value = trim((string) $value);
            if ((function_exists('mb_strlen') ? mb_strlen($value) : strlen($value)) > 8000) return $this->fail($label . ' cannot exceed 8000 characters.');
            return $this->ok(array('value'=>$value));
        }
        if ($type === 'number') {
            if (filter_var($value, FILTER_VALIDATE_INT) === false) return $this->fail($label . ' must be a whole number.');
            return $this->ok(array('value'=>(int) $value));
        }
        if ($type === 'decimal') {
            if (!is_numeric($value)) return $this->fail($label . ' must be a number.');
            return $this->ok(array('value'=>(float) $value));
        }
        if ($type === 'date') {
            $value = trim((string) $value);
            $dt = \DateTime::createFromFormat('Y-m-d', $value);
            if (!$dt || $dt->format('Y-m-d') !== $value) return $this->fail($label . ' must be a valid date.');
            return $this->ok(array('value'=>$value));
        }
        if ($type === 'datetime') {
            $raw = trim((string) $value);
            $ts = strtotime($raw);
            if (!$ts) return $this->fail($label . ' must be a valid date and time.');
            return $this->ok(array('value'=>date('Y-m-d H:i:s', $ts)));
        }
        if ($type === 'boolean') {
            if (is_bool($value)) return $this->ok(array('value'=>$value ? 1 : 0));
            $text = strtolower(trim((string) $value));
            if (in_array($text, array('1','true','yes','on'), true)) return $this->ok(array('value'=>1));
            if (in_array($text, array('0','false','no','off'), true)) return $this->ok(array('value'=>0));
            return $this->fail($label . ' must be Yes or No.');
        }
        if ($type === 'url') {
            $value = trim((string) $value);
            if (!filter_var($value, FILTER_VALIDATE_URL)) return $this->fail($label . ' must be a valid URL.');
            return $this->ok(array('value'=>$value));
        }
        if ($type === 'email') {
            $value = trim((string) $value);
            if (!filter_var($value, FILTER_VALIDATE_EMAIL)) return $this->fail($label . ' must be a valid email address.');
            return $this->ok(array('value'=>$value));
        }
        if ($type === 'user') {
            $userId = is_numeric($value) ? (int) $value : 0;
            if ($userId <= 0) return $this->fail($label . ' must reference an ERP user.');
            $exists = $this->scalar("SELECT COUNT(*) FROM " . $this->tableName('people') . " WHERE brand_id=? AND erp_user_id=? AND status='active'", array($brandId,$userId), 0);
            if ((int) $exists <= 0) return $this->fail($label . ' references an unavailable ERP user.');
            return $this->ok(array('value'=>$userId));
        }
        if ($type === 'team') {
            $teamId = is_numeric($value) ? (int) $value : 0;
            if ($teamId <= 0) return $this->fail($label . ' must reference a Team.');
            $exists = $this->scalar("SELECT COUNT(*) FROM " . $this->tableName('teams') . " WHERE brand_id=? AND id=? AND status='active'", array($brandId,$teamId), 0);
            if ((int) $exists <= 0) return $this->fail($label . ' references an unavailable Team.');
            return $this->ok(array('value'=>$teamId));
        }
        if ($type === 'select' || $type === 'multi_select') {
            $allowed = array();
            foreach ($definition['options'] ?? array() as $option) {
                if (empty($option['is_active']) && array_key_exists('is_active',$option)) continue;
                $allowed[(string) ($option['value'] ?? $option['option_value'] ?? '')] = true;
            }
            if ($type === 'select') {
                $selected = trim((string) $value);
                if (!isset($allowed[$selected])) return $this->fail($label . ' contains an unavailable option.');
                return $this->ok(array('value'=>$selected));
            }
            if (is_string($value)) $value = preg_split('/\s*,\s*/', $value, -1, PREG_SPLIT_NO_EMPTY);
            if (!is_array($value)) return $this->fail($label . ' must contain one or more valid options.');
            $selected = array();
            foreach ($value as $item) {
                $item = trim((string) $item);
                if ($item === '') continue;
                if (!isset($allowed[$item])) return $this->fail($label . ' contains an unavailable option: ' . $item . '.');
                $selected[$item] = $item;
            }
            return $this->ok(array('value'=>array_values($selected)));
        }
        return $this->fail('Unsupported custom field type.');
    }

    private function validateStoredSelectValuesRemainAvailable(int $brandId, int $fieldId, string $fieldType, array $options): array
    {
        if (!in_array(strtolower($fieldType), array('select', 'multi_select'), true)) return $this->ok();
        $allowed = array();
        foreach ($options as $option) {
            $value = (string) ($option['value'] ?? $option['option_value'] ?? '');
            if ($value !== '') $allowed[$value] = true;
        }
        $rows = $this->fetchAll('SELECT value_json FROM pm_custom_field_values WHERE brand_id=? AND field_id=?', array($brandId, $fieldId));
        foreach ($rows as $row) {
            $stored = $this->decodeStoredValue($row['value_json'] ?? null);
            $values = is_array($stored) ? $stored : array($stored);
            foreach ($values as $value) {
                if ($this->isEmptyValue($value)) continue;
                $value = (string) $value;
                if (!isset($allowed[$value])) {
                    return $this->fail('Option "' . $value . '" is already used by saved records and cannot be removed. Keep the option, or archive this custom field and create a replacement.');
                }
            }
        }
        return $this->ok();
    }

    private function normalizeDefinition(array $row, array $options): array
    {
        return array(
            'id'=>(int)($row['id']??0),
            'brand_id'=>(int)($row['brand_id']??0),
            'project_id'=>(int)($row['project_id']??0),
            'scope'=>(int)($row['project_id']??0)>0?'project':'global',
            'entity_type'=>(string)($row['entity_type']??''),
            'field_key'=>(string)($row['field_key']??''),
            'key'=>(string)($row['field_key']??''),
            'label'=>(string)($row['label']??''),
            'field_type'=>(string)($row['field_type']??'text'),
            'type'=>(string)($row['field_type']??'text'),
            'help_text'=>(string)($row['help_text']??''),
            'is_required'=>(int)($row['is_required']??0),
            'required'=>(int)($row['is_required']??0),
            'default_value_json'=>$row['default_value_json']??null,
            'default_value'=>$this->decodeStoredValue($row['default_value_json']??null),
            'sort_order'=>(int)($row['sort_order']??100),
            'is_active'=>(int)($row['is_active']??0),
            'archived'=>empty($row['is_active'])?1:0,
            'options'=>$options,
            'created_at'=>(string)($row['created_at']??''),
            'updated_at'=>(string)($row['updated_at']??''),
            'archived_at'=>$row['archived_at']??null,
        );
    }

    private function optionsForDefinitions(int $brandId, array $definitions, bool $includeInactive): array
    {
        $ids = array_values(array_filter(array_map(function (array $row): int { return (int) ($row['id'] ?? 0); }, $definitions)));
        if (empty($ids)) return array();
        $params = array_merge(array($brandId), $ids);
        $rows = $this->fetchAll('SELECT * FROM pm_custom_field_options WHERE brand_id=? AND field_id IN (' . implode(',', array_fill(0,count($ids),'?')) . ')' . ($includeInactive ? '' : ' AND is_active=1') . ' ORDER BY field_id ASC,sort_order ASC,option_label ASC,id ASC', $params);
        $out = array();
        foreach ($rows as $row) {
            $fieldId = (int) ($row['field_id'] ?? 0);
            if (!isset($out[$fieldId])) $out[$fieldId] = array();
            $out[$fieldId][] = array('id'=>(int)($row['id']??0),'value'=>(string)($row['option_value']??''),'label'=>(string)($row['option_label']??''),'sort_order'=>(int)($row['sort_order']??100),'is_active'=>(int)($row['is_active']??0));
        }
        return $out;
    }

    private function normalizeOptions($input): array
    {
        if (is_string($input)) $input = preg_split('/\r\n|\r|\n|,/', $input);
        if (!is_array($input)) return array();
        $out = array();
        $sort = 10;
        foreach ($input as $item) {
            if (is_array($item)) {
                $label = trim((string) ($item['label'] ?? $item['option_label'] ?? $item['value'] ?? $item['option_value'] ?? ''));
                $value = trim((string) ($item['value'] ?? $item['option_value'] ?? $label));
            } else {
                $label = trim((string) $item);
                $value = $label;
            }
            if ($label === '' || $value === '') continue;
            if ((function_exists('mb_strlen') ? mb_strlen($label) : strlen($label)) > 120 || (function_exists('mb_strlen') ? mb_strlen($value) : strlen($value)) > 120) continue;
            if (isset($out[$value])) continue;
            $out[$value] = array('value'=>$value,'label'=>$label,'sort_order'=>$sort,'is_active'=>1);
            $sort += 10;
        }
        return array_values($out);
    }

    private function syncOptions(int $brandId, int $fieldId, array $options): void
    {
        $this->executeStatement('UPDATE pm_custom_field_options SET is_active=0,updated_at=? WHERE brand_id=? AND field_id=?', array($this->now(),$brandId,$fieldId));
        foreach ($options as $option) {
            $existing = $this->fetchOne('SELECT id FROM pm_custom_field_options WHERE brand_id=? AND field_id=? AND option_value=? LIMIT 1', array($brandId,$fieldId,(string)$option['value']));
            $data = array('option_label'=>(string)$option['label'],'sort_order'=>(int)$option['sort_order'],'is_active'=>1,'updated_at'=>$this->now());
            if (!empty($existing)) $this->updateRows('pm_custom_field_options',$data,array('brand_id'=>$brandId,'id'=>(int)$existing['id']));
            else $this->insertRow('pm_custom_field_options',array('brand_id'=>$brandId,'field_id'=>$fieldId,'option_value'=>(string)$option['value'],'option_label'=>(string)$option['label'],'sort_order'=>(int)$option['sort_order'],'is_active'=>1,'created_at'=>$this->now()));
        }
    }

    private function normalizeEntityType(string $entityType): string
    {
        $entityType = strtolower(trim($entityType));
        if ($entityType === 'work-item' || $entityType === 'workitem') $entityType = self::ENTITY_WORK_ITEM;
        if (!in_array($entityType, array(self::ENTITY_PROJECT,self::ENTITY_WORK_ITEM), true)) throw new RuntimeException('Custom fields currently support Project and Work Item entities only.');
        return $entityType;
    }

    private function encodeStoredValue($value): string
    {
        $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return is_string($json) ? $json : 'null';
    }

    private function decodeStoredValue($json)
    {
        if ($json === null || $json === '') return null;
        if (!is_string($json)) return $json;
        $decoded = json_decode($json, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
    }

    private function isEmptyValue($value): bool
    {
        if ($value === null) return true;
        if (is_string($value)) return trim($value) === '';
        if (is_array($value)) return count($value) === 0;
        return false;
    }

    private function truncateNullable($value, int $limit): ?string
    {
        $value = trim((string) $value);
        if ($value === '') return null;
        if (function_exists('mb_substr')) return mb_substr($value, 0, $limit);
        return substr($value, 0, $limit);
    }

    private function columnExists(string $table, string $column): bool
    {
        $count = $this->scalar('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?', array($table,$column), 0);
        return (int) $count > 0;
    }

    private function logActivity(int $brandId, int $projectId, string $objectType, int $objectId, string $actionKey, string $message, int $actorId, string $actorName, array $metadata): void
    {
        if (!$this->tableExists($this->tableName('activity_logs'))) return;
        try {
            $this->insertRow($this->tableName('activity_logs'), array(
                'brand_id'=>$brandId,
                'project_id'=>$projectId > 0 ? $projectId : null,
                'object_type'=>$objectType,
                'object_id'=>$objectId > 0 ? $objectId : null,
                'action_key'=>$actionKey,
                'message'=>substr($message,0,260),
                'actor_user_id'=>$actorId > 0 ? $actorId : null,
                'actor_name'=>substr($actorName !== '' ? $actorName : 'ERP User',0,120),
                'metadata_json'=>$this->jsonEncode($metadata),
                'created_at'=>$this->now(),
            ));
        } catch (\Throwable $ignore) {
        }
    }

    private function ok(array $data = array(), string $message = 'Success'): array
    {
        return array('success'=>true,'message'=>$message,'data'=>$data);
    }

    private function fail(string $message): array
    {
        return array('success'=>false,'message'=>$message,'data'=>array());
    }
}
