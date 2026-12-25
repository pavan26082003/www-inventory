<?php

namespace App\Models\Dms;

/**
 * Step 17 — Template Builder / Placeholder Mapping model.
 * PHP 7.4.33 compatible.
 */
class DmsTemplateBuilderModel extends DmsBaseModel
{
    public function data(array $filters = array())
    {
        $filters['module'] = 'HRMS';
        $templates = $this->templates($filters);
        return array(
            'templates' => $templates,
            'stats' => $this->stats($templates),
            'placeholders' => $this->placeholders(),
            'mappings' => $this->mappings(isset($filters['template_key']) ? (string) $filters['template_key'] : ''),
            'versions' => $this->versions(isset($filters['template_key']) ? (string) $filters['template_key'] : ''),
            'generation_rules' => $this->generationRules(),
            'generation_history' => $this->generationHistory('HRMS'),
            'modules' => array('HRMS'),
            'document_types' => array('Offer Letter', 'Appointment Letter', 'Joining Form', 'Employee Agreement'),
            'hr_ready_templates' => $this->hrReadyTemplates(),
            'hr_ready_defaults' => $this->hrReadyDefaults(),
        );
    }

    public function templates(array $filters = array())
    {
        if (!$this->tableExists('dms_templates')) {
            return $this->fallbackTemplateRows();
        }

        try {
            $builder = $this->dmsDb()->table('dms_templates');
            if (!empty($filters['search'])) {
                $q = (string) $filters['search'];
                $builder->groupStart()
                    ->like('template_key', $q)
                    ->orLike('template_name', $q)
                    ->orLike('document_type', $q)
                    ->orLike('module_name', $q)
                    ->groupEnd();
            }
            if (!empty($filters['module'])) { $builder->where('module_name', (string) $filters['module']); }
            if (!empty($filters['status'])) { $builder->where('status', (string) $filters['status']); }
            if (!empty($filters['document_type'])) { $builder->where('document_type', (string) $filters['document_type']); }
            $order = $this->tableHasColumn('dms_templates', 'updated_at') ? 'updated_at' : 'id';
            $rows = $builder->orderBy($order, 'DESC')->limit(200)->get()->getResultArray();
            $out = array();
            foreach ($rows as $row) { $out[] = $this->normalizeTemplateRow($row); }
            return $out;
        } catch (\Throwable $e) {
            log_message('warning', 'DMS template builder list failed: ' . $e->getMessage());
            return $this->fallbackTemplateRows();
        }
    }

    public function getTemplate($idOrKey)
    {
        if (!$this->tableExists('dms_templates')) { return array(); }
        try {
            $builder = $this->dmsDb()->table('dms_templates');
            if (is_numeric($idOrKey)) { $builder->where('id', (int) $idOrKey); }
            else { $builder->where('template_key', (string) $idOrKey); }
            $row = $builder->get()->getRowArray();
            return $row ? $this->normalizeTemplateRow($row) : array();
        } catch (\Throwable $e) { return array(); }
    }

    public function saveTemplate(array $data)
    {
        if (!$this->tableExists('dms_templates')) {
            return array('success' => false, 'message' => 'dms_templates table is missing. Import Step 17 SQL first.');
        }

        $id = (int) ($data['id'] ?? 0);
        $name = trim((string) ($data['template_name'] ?? $data['name'] ?? ''));
        $key = trim((string) ($data['template_key'] ?? $data['key'] ?? ''));
        $body = (string) ($data['template_body'] ?? $data['body'] ?? '');
        if ($name === '') { return array('success' => false, 'message' => 'Template name is required.'); }
        if ($key === '') { $key = $this->slugKey($name); }
        if ($body === '') { return array('success' => false, 'message' => 'Template body is required.'); }

        $validation = $this->validateTemplateBody($body, $key);
        $now = $this->nowDateTime();
        $payload = array(
            'template_key' => $key,
            'template_name' => $name,
            'document_type' => trim((string) ($data['document_type'] ?? 'General Letter')),
            'module_name' => trim((string) ($data['module_name'] ?? $data['module'] ?? 'DMS')),
            'record_type' => trim((string) ($data['record_type'] ?? 'Record')),
            'department' => trim((string) ($data['department'] ?? '')),
            'template_category' => trim((string) ($data['template_category'] ?? 'business_document')),
            'template_description' => trim((string) ($data['template_description'] ?? '')),
            'template_body' => $body,
            'preview_css' => (string) ($data['preview_css'] ?? ''),
            'header_html' => (string) ($data['header_html'] ?? ''),
            'footer_html' => (string) ($data['footer_html'] ?? ''),
            'paper_size' => trim((string) ($data['paper_size'] ?? 'A4')),
            'orientation' => trim((string) ($data['orientation'] ?? 'portrait')),
            'watermark_text' => trim((string) ($data['watermark_text'] ?? 'DRAFT')),
            'requires_approval' => !empty($data['requires_approval']) ? 1 : 0,
            'requires_esign' => !empty($data['requires_esign']) ? 1 : 0,
            'placeholder_count' => count($validation['placeholders']),
            'missing_required_count' => count($validation['missing_required_placeholders']),
            'validation_status' => empty($validation['missing_required_placeholders']) ? 'valid' : 'warning',
            'validation_message' => empty($validation['missing_required_placeholders']) ? 'Template placeholders validated.' : 'Missing mappings: ' . implode(', ', $validation['missing_required_placeholders']),
            'status' => trim((string) ($data['status'] ?? 'draft')),
            'updated_at' => $now,
        );
        if ($id <= 0) {
            $payload['created_at'] = $now;
            $payload['owner_user_id'] = $this->currentUserId();
            $payload['owner_name'] = $this->currentUserName();
        }

        try {
            $db = $this->dmsDb();
            $filtered = $this->filterExistingColumns('dms_templates', $payload);
            if ($id > 0) {
                $old = $db->table('dms_templates')->where('id', $id)->get()->getRowArray();
                $db->table('dms_templates')->where('id', $id)->update($filtered);
            } else {
                if ($db->table('dms_templates')->where('template_key', $key)->countAllResults() > 0) {
                    return array('success' => false, 'message' => 'Template key already exists.');
                }
                $db->table('dms_templates')->insert($filtered);
                $id = (int) $db->insertID();
                $old = array();
            }

            $this->syncMappingsFromBody($id, $key, $body);
            $versionNo = $this->nextVersionNo($key);
            $this->createVersionSnapshot($id, $key, $name, $body, (string) ($data['preview_css'] ?? ''), $versionNo, 'draft', 'Template saved from builder');
            $this->recordEvent($id, $key, $old ? 'template_updated' : 'template_created', $old ? 'Template updated' : 'Template created', array('validation' => $validation));
            $this->writeAuditLog(array('action' => $old ? 'template_updated' : 'template_created', 'description' => 'Template builder saved: ' . $name, 'module_name' => 'DMS'));

            return array('success' => true, 'message' => 'Template saved.', 'template_id' => $id, 'template_key' => $key, 'validation' => $validation);
        } catch (\Throwable $e) {
            log_message('error', 'DMS template save failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to save template: ' . $e->getMessage());
        }
    }

    public function preview(array $data)
    {
        $template = array();
        $id = (int) ($data['id'] ?? 0);
        $key = trim((string) ($data['template_key'] ?? ''));
        if ($id > 0 || $key !== '') { $template = $this->getTemplate($id > 0 ? $id : $key); }
        $name = trim((string) ($data['template_name'] ?? $data['name'] ?? ($template['template_name'] ?? 'Template Preview')));
        $body = (string) ($data['template_body'] ?? $data['body'] ?? ($template['template_body'] ?? ''));
        $css = (string) ($data['preview_css'] ?? ($template['preview_css'] ?? ''));
        $header = (string) ($data['header_html'] ?? ($template['header_html'] ?? ''));
        $footer = (string) ($data['footer_html'] ?? ($template['footer_html'] ?? ''));
        $watermark = (string) ($data['watermark_text'] ?? ($template['watermark_text'] ?? 'DRAFT'));
        $fields = $this->sampleFieldsForTemplate($body, $key !== '' ? $key : (string) ($template['template_key'] ?? ''));
        $merged = $this->mergeBody($body, $fields);
        return array(
            'success' => true,
            'html' => $this->wrapPreviewHtml($name, $merged, $fields, $css, $header, $footer, $watermark),
            'fields' => $fields,
            'validation' => $this->validateTemplateBody($body, $key),
        );
    }

    public function publish($idOrKey)
    {
        $template = $this->getTemplate($idOrKey);
        if (empty($template)) { return array('success' => false, 'message' => 'Template not found.'); }
        try {
            $now = $this->nowDateTime();
            $db = $this->dmsDb();
            $db->table('dms_templates')->where('id', (int) $template['id'])->update($this->filterExistingColumns('dms_templates', array(
                'status' => 'active',
                'validation_status' => 'valid',
                'approved_by' => $this->currentUserId(),
                'approved_by_name' => $this->currentUserName(),
                'approved_at' => $now,
                'updated_at' => $now,
            )));
            if ($this->tableExists('dms_template_versions')) {
                $db->table('dms_template_versions')->where('template_key', (string) $template['template_key'])->update(array('is_current' => 0));
                $this->createVersionSnapshot((int) $template['id'], (string) $template['template_key'], (string) $template['template_name'], (string) $template['template_body'], (string) ($template['preview_css'] ?? ''), $this->nextVersionNo((string) $template['template_key']), 'published', 'Published template version');
            }
            $this->recordEvent((int) $template['id'], (string) $template['template_key'], 'template_published', 'Template published', array());
            return array('success' => true, 'message' => 'Template published.', 'template' => $this->getTemplate((int) $template['id']));
        } catch (\Throwable $e) { return array('success' => false, 'message' => 'Publish failed: ' . $e->getMessage()); }
    }

    public function duplicate($idOrKey)
    {
        $template = $this->getTemplate($idOrKey);
        if (empty($template)) { return array('success' => false, 'message' => 'Template not found.'); }
        $name = (string) $template['template_name'] . ' Copy';
        $key = $this->uniqueKey($this->slugKey((string) $template['template_key'] . '_copy'));
        $data = $template;
        $data['id'] = 0;
        $data['template_name'] = $name;
        $data['template_key'] = $key;
        $data['status'] = 'draft';
        $result = $this->saveTemplate($data);
        if (!empty($result['success'])) { $result['message'] = 'Template duplicated.'; }
        return $result;
    }

    public function archive($idOrKey)
    {
        $template = $this->getTemplate($idOrKey);
        if (empty($template)) { return array('success' => false, 'message' => 'Template not found.'); }
        try {
            $this->dmsDb()->table('dms_templates')->where('id', (int) $template['id'])->update($this->filterExistingColumns('dms_templates', array('status' => 'archived', 'updated_at' => $this->nowDateTime())));
            $this->recordEvent((int) $template['id'], (string) $template['template_key'], 'template_archived', 'Template archived', array());
            return array('success' => true, 'message' => 'Template archived.');
        } catch (\Throwable $e) { return array('success' => false, 'message' => 'Archive failed: ' . $e->getMessage()); }
    }

    public function saveMapping(array $data)
    {
        if (!$this->tableExists('dms_template_placeholder_mappings')) { return array('success' => false, 'message' => 'Mapping table missing. Import Step 17 SQL.'); }
        $templateKey = trim((string) ($data['template_key'] ?? ''));
        $placeholderKey = trim((string) ($data['placeholder_key'] ?? ''));
        if ($templateKey === '' || $placeholderKey === '') { return array('success' => false, 'message' => 'Template key and placeholder key are required.'); }
        $template = $this->getTemplate($templateKey);
        $payload = array(
            'template_id' => (int) ($template['id'] ?? 0) ?: null,
            'template_key' => $templateKey,
            'placeholder_key' => $placeholderKey,
            'source_module' => trim((string) ($data['source_module'] ?? '')),
            'source_table' => trim((string) ($data['source_table'] ?? '')),
            'source_field' => trim((string) ($data['source_field'] ?? '')),
            'fallback_value' => trim((string) ($data['fallback_value'] ?? '')),
            'transform_rule' => trim((string) ($data['transform_rule'] ?? '')),
            'is_required' => !empty($data['is_required']) ? 1 : 0,
            'validation_rule' => trim((string) ($data['validation_rule'] ?? '')),
            'sort_order' => (int) ($data['sort_order'] ?? 100),
            'status' => trim((string) ($data['status'] ?? 'active')),
            'updated_at' => $this->nowDateTime(),
        );
        try {
            $db = $this->dmsDb();
            $existing = $db->table('dms_template_placeholder_mappings')->where('template_key', $templateKey)->where('placeholder_key', $placeholderKey)->get()->getRowArray();
            if ($existing) { $db->table('dms_template_placeholder_mappings')->where('id', (int) $existing['id'])->update($payload); }
            else { $payload['created_at'] = $this->nowDateTime(); $db->table('dms_template_placeholder_mappings')->insert($payload); }
            $this->recordEvent((int) ($template['id'] ?? 0), $templateKey, 'placeholder_mapping_saved', 'Placeholder mapping saved', $payload);
            return array('success' => true, 'message' => 'Placeholder mapping saved.');
        } catch (\Throwable $e) { return array('success' => false, 'message' => 'Mapping save failed: ' . $e->getMessage()); }
    }

    public function validateTemplate($idOrKey)
    {
        $template = $this->getTemplate($idOrKey);
        if (empty($template)) { return array('success' => false, 'message' => 'Template not found.'); }
        $validation = $this->validateTemplateBody((string) ($template['template_body'] ?? ''), (string) ($template['template_key'] ?? ''));
        try {
            $this->dmsDb()->table('dms_templates')->where('id', (int) $template['id'])->update($this->filterExistingColumns('dms_templates', array(
                'placeholder_count' => count($validation['placeholders']),
                'missing_required_count' => count($validation['missing_required_placeholders']),
                'validation_status' => empty($validation['missing_required_placeholders']) ? 'valid' : 'warning',
                'validation_message' => empty($validation['missing_required_placeholders']) ? 'Template placeholders validated.' : 'Missing mappings: ' . implode(', ', $validation['missing_required_placeholders']),
                'updated_at' => $this->nowDateTime(),
            )));
        } catch (\Throwable $e) { /* ignore */ }
        return array('success' => true, 'message' => 'Template validated.', 'validation' => $validation);
    }

    public function placeholders()
    {
        if (!$this->tableExists('dms_template_placeholders')) { return $this->fallbackPlaceholders(); }
        try {
            return $this->dmsDb()->table('dms_template_placeholders')->where('status !=', 'deleted')->orderBy('sort_order', 'ASC')->orderBy('placeholder_key', 'ASC')->limit(300)->get()->getResultArray();
        } catch (\Throwable $e) { return $this->fallbackPlaceholders(); }
    }

    public function mappings($templateKey = '')
    {
        if (!$this->tableExists('dms_template_placeholder_mappings')) { return array(); }
        try {
            $builder = $this->dmsDb()->table('dms_template_placeholder_mappings');
            if ($templateKey !== '') { $builder->where('template_key', $templateKey); }
            return $builder->orderBy('template_key', 'ASC')->orderBy('sort_order', 'ASC')->limit(300)->get()->getResultArray();
        } catch (\Throwable $e) { return array(); }
    }

    public function versions($templateKey = '')
    {
        if (!$this->tableExists('dms_template_versions')) { return array(); }
        try {
            $builder = $this->dmsDb()->table('dms_template_versions');
            if ($templateKey !== '') { $builder->where('template_key', $templateKey); }
            return $builder->orderBy('id', 'DESC')->limit(100)->get()->getResultArray();
        } catch (\Throwable $e) { return array(); }
    }

    public function generationHistory($moduleName = 'HRMS')
    {
        if (!$this->tableExists('dms_template_generation_history')) { return array(); }
        try {
            $builder = $this->dmsDb()->table('dms_template_generation_history');
            $moduleName = strtoupper(trim((string) $moduleName));
            if ($moduleName !== '') {
                $builder->groupStart()
                    ->where('module_name', $moduleName)
                    ->orWhere('module_name', strtolower($moduleName))
                    ->orLike('template_key', 'offer_letter')
                    ->orLike('template_key', 'appointment_letter')
                    ->groupEnd();
            }
            return $builder->orderBy('id', 'DESC')->limit(75)->get()->getResultArray();
        } catch (\Throwable $e) { return array(); }
    }

    /**
     * Ready-to-use templates exposed to HRMS only. This list is intentionally no-code.
     * HRMS owns the onboarding screen; DMS only supplies HR templates and stores final HRMS documents.
     *
     * @return array
     */
    public function hrReadyTemplates()
    {
        $rows = array();
        foreach ($this->templates(array('module' => 'HRMS')) as $row) {
            $status = strtolower((string) ($row['status'] ?? ''));
            $type = strtolower((string) ($row['document_type'] ?? $row['template_name'] ?? ''));
            if (strpos($status, 'archiv') !== false) { continue; }
            if (strpos($type, 'offer') === false && strpos($type, 'appointment') === false) { continue; }
            $rows[] = array_merge($row, array(
                'is_ready_for_hr' => 1,
                'needs_code' => 0,
                'generation_mode' => 'basic_form',
                'description' => (string) ($row['template_description'] ?? 'Ready-to-use HR document template'),
            ));
        }

        if (!$rows) {
            $rows = $this->fallbackHrReadyTemplates();
        }
        return $rows;
    }

    /**
     * Basic fields accepted from HRMS onboarding. These are business fields, not code/placeholders.
     *
     * @return array
     */
    public function hrReadyDefaults()
    {
        return array(
            'company_name' => getenv('DMS_COMPANY_NAME') ?: 'Acme Corp',
            'employee_name' => 'Ravi Kumar',
            'employee_code' => 'EMP-0001',
            'designation' => 'Software Developer',
            'department' => 'Engineering',
            'joining_date' => date('Y-m-d', strtotime('+15 days')),
            'salary_ctc' => '480000',
            'work_location' => 'HQ Mumbai',
            'reporting_manager' => 'Department Manager',
            'offer_valid_until' => date('Y-m-d', strtotime('+7 days')),
            'hr_signatory_name' => 'HR Manager',
        );
    }

    /**
     * Preview a HR template using fields supplied by HRMS onboarding or sample fallback fields.
     *
     * @param array $data
     * @return array
     */
    public function previewHrReady(array $data)
    {
        $templateKey = $this->resolveSubmittedTemplateKey($data);
        if ($templateKey === '') { return array('success' => false, 'message' => 'Select a HR template first.'); }
        $fields = $this->hrFieldsFromPayload($data);
        try {
            $uploadModel = new UploadDocumentsModel();
            $preview = $uploadModel->getTemplatePreviewHtml($templateKey, 'HRMS', (string) ($fields['employee_code'] ?? ''), $fields);
            if (empty($preview['success'])) { return $preview; }
            $preview['message'] = 'Preview ready.';
            return $preview;
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Preview failed: ' . $e->getMessage());
        }
    }

    /**
     * Generate/store an HRMS document only when called by HRMS onboarding. DMS must not be the HR-facing generation screen.
     *
     * @param array $data
     * @return array
     */
    public function generateHrReady(array $data)
    {
        $templateKey = $this->resolveSubmittedTemplateKey($data);
        if ($templateKey === '') { return array('success' => false, 'message' => 'Select a HR template first.'); }
        $fields = $this->hrFieldsFromPayload($data);
        if (trim((string) ($fields['employee_name'] ?? '')) === '') { return array('success' => false, 'message' => 'Employee / candidate name is required.'); }
        if (trim((string) ($fields['designation'] ?? '')) === '') { return array('success' => false, 'message' => 'Designation is required.'); }

        $action = strtolower(trim((string) ($data['generation_action'] ?? 'draft')));
        try {
            $uploadModel = new UploadDocumentsModel();
            $result = $uploadModel->generateFromTemplate(array(
                'template_key' => $templateKey,
                'template_id' => (string) ($data['template_id'] ?? ''),
                'module_name' => 'HRMS',
                'record_id' => (string) ($fields['employee_code'] ?? ''),
                'manual_fields' => $fields,
                'send_approval' => ($action === 'approval' || $action === 'esign') ? 1 : 0,
                'request_esign' => ($action === 'esign') ? 1 : 0,
                'generation_source' => 'hrms_onboarding',
            ));
            if (!empty($result['success'])) {
                $result['message'] = 'HRMS document stored in DMS as a controlled draft. It is now available in Document Library.';
                $this->writeAuditLog(array(
                    'action' => 'hr_ready_template_generated',
                    'module_name' => 'HRMS',
                    'description' => 'HRMS onboarding generated template and stored it in DMS: ' . $templateKey,
                    'document_id' => (int) ($result['document_id'] ?? 0) ?: null,
                ));
            }
            return $result;
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Generation failed: ' . $e->getMessage());
        }
    }

    protected function resolveSubmittedTemplateKey(array $data)
    {
        $key = trim((string) ($data['template_key'] ?? ''));
        if ($key !== '') { return $key; }
        $id = trim((string) ($data['template_id'] ?? $data['id'] ?? ''));
        if ($id === '') { return ''; }
        $template = $this->getTemplate($id);
        return (string) ($template['template_key'] ?? $id);
    }

    protected function hrFieldsFromPayload(array $data)
    {
        $defaults = $this->hrReadyDefaults();
        $src = isset($data['manual_fields']) && is_array($data['manual_fields']) ? $data['manual_fields'] : $data;
        $fields = array();
        foreach ($defaults as $key => $default) {
            $fields[$key] = trim((string) ($src[$key] ?? $data[$key] ?? $default));
        }
        $fields['employee_id'] = trim((string) ($src['employee_id'] ?? $src['employee_code'] ?? $fields['employee_code']));
        $fields['record_no'] = $fields['employee_code'] !== '' ? $fields['employee_code'] : ('HR-DRAFT-' . date('YmdHis'));
        $fields['record_type'] = 'Employee';
        $fields['module_name'] = 'HRMS';
        $fields['current_date'] = date('d M Y');
        $fields['offer_date'] = $fields['current_date'];
        $fields['joining_date_formatted'] = $this->formatHumanDate((string) ($fields['joining_date'] ?? ''));
        $fields['offer_valid_until_formatted'] = $this->formatHumanDate((string) ($fields['offer_valid_until'] ?? ''));
        $fields['salary_ctc_formatted'] = $this->formatCurrencyLike((string) ($fields['salary_ctc'] ?? ''));
        if (empty($fields['salary_ctc'])) { $fields['salary_ctc'] = $fields['salary_ctc_formatted']; }
        return $fields;
    }

    protected function formatHumanDate($value)
    {
        $value = trim((string) $value);
        if ($value === '') { return ''; }
        $ts = strtotime($value);
        return $ts ? date('d M Y', $ts) : $value;
    }

    protected function formatCurrencyLike($value)
    {
        $value = trim((string) $value);
        if ($value === '') { return ''; }
        $plain = preg_replace('/[^0-9.]/', '', $value);
        if ($plain === '') { return $value; }
        return '₹' . number_format((float) $plain, 0, '.', ',');
    }

    protected function fallbackHrReadyTemplates()
    {
        return array(
            array('id' => 0, 'template_key' => 'offer_letter_standard', 'key' => 'offer_letter_standard', 'template_name' => 'Offer Letter — Standard', 'name' => 'Offer Letter — Standard', 'module_name' => 'HRMS', 'module' => 'HRMS', 'document_type' => 'Offer Letter', 'record_type' => 'Employee', 'status' => 'active', 'template_description' => 'Default ready-to-use offer letter.'),
            array('id' => 0, 'template_key' => 'offer_letter_probation', 'key' => 'offer_letter_probation', 'template_name' => 'Offer Letter — Probation', 'name' => 'Offer Letter — Probation', 'module_name' => 'HRMS', 'module' => 'HRMS', 'document_type' => 'Offer Letter', 'record_type' => 'Employee', 'status' => 'active', 'template_description' => 'Offer letter with probation clause.'),
            array('id' => 0, 'template_key' => 'appointment_letter_standard', 'key' => 'appointment_letter_standard', 'template_name' => 'Appointment Letter — Standard', 'name' => 'Appointment Letter — Standard', 'module_name' => 'HRMS', 'module' => 'HRMS', 'document_type' => 'Appointment Letter', 'record_type' => 'Employee', 'status' => 'active', 'template_description' => 'Standard appointment confirmation letter.'),
        );
    }

    protected function generationRules()
    {
        if (!$this->tableExists('dms_template_generation_rules')) { return array(); }
        try { return $this->dmsDb()->table('dms_template_generation_rules')->orderBy('template_key', 'ASC')->get()->getResultArray(); }
        catch (\Throwable $e) { return array(); }
    }

    protected function normalizeTemplateRow(array $row)
    {
        $key = (string) ($row['template_key'] ?? $row['key'] ?? '');
        $name = (string) ($row['template_name'] ?? $row['name'] ?? 'Template');
        $module = (string) ($row['module_name'] ?? $row['module'] ?? 'DMS');
        $type = (string) ($row['document_type'] ?? $row['type'] ?? 'General');
        return array_merge($row, array(
            'id' => (int) ($row['id'] ?? 0),
            'key' => $key,
            'template_key' => $key,
            'name' => $name,
            'template_name' => $name,
            'module' => $module,
            'module_name' => $module,
            'dept' => (string) ($row['department'] ?? $module),
            'type' => $type,
            'document_type' => $type,
            'version' => (string) ($row['template_version_no'] ?? $row['version_no'] ?? '1.0'),
            'version_no' => (string) ($row['template_version_no'] ?? $row['version_no'] ?? '1.0'),
            'createdBy' => (string) ($row['owner_name'] ?? $row['created_by_name'] ?? 'System'),
            'updated' => (string) ($row['updated_at'] ?? $row['created_at'] ?? ''),
            'status' => (string) ($row['status'] ?? 'draft'),
            'body' => (string) ($row['template_body'] ?? ''),
        ));
    }

    protected function stats(array $templates)
    {
        $stats = array('total_templates' => count($templates), 'active' => 0, 'draft' => 0, 'archived' => 0, 'system' => 0, 'warnings' => 0);
        foreach ($templates as $row) {
            $status = strtolower((string) ($row['status'] ?? 'draft'));
            if (strpos($status, 'active') !== false || strpos($status, 'publish') !== false) { $stats['active']++; }
            elseif (strpos($status, 'archive') !== false) { $stats['archived']++; }
            else { $stats['draft']++; }
            if (!empty($row['is_system_template'])) { $stats['system']++; }
            if (($row['validation_status'] ?? '') === 'warning') { $stats['warnings']++; }
        }
        return $stats;
    }

    protected function validateTemplateBody($body, $templateKey = '')
    {
        $placeholders = $this->extractPlaceholders($body);
        $mapped = array();
        foreach ($this->mappings($templateKey) as $m) { $mapped[(string) ($m['placeholder_key'] ?? '')] = true; }
        $missing = array();
        foreach ($placeholders as $ph) {
            if (!isset($mapped[$ph]) && $this->placeholderIsRequired($ph)) { $missing[] = $ph; }
        }
        return array(
            'placeholders' => $placeholders,
            'placeholder_count' => count($placeholders),
            'missing_required_placeholders' => array_values(array_unique($missing)),
            'status' => empty($missing) ? 'valid' : 'warning',
        );
    }

    protected function extractPlaceholders($body)
    {
        preg_match_all('/{{\s*([a-zA-Z0-9_.-]+)\s*}}/', (string) $body, $matches);
        return array_values(array_unique(isset($matches[1]) ? $matches[1] : array()));
    }

    protected function placeholderIsRequired($key)
    {
        foreach ($this->placeholders() as $p) {
            if ((string) ($p['placeholder_key'] ?? '') === (string) $key) { return !empty($p['is_required']); }
        }
        return false;
    }

    protected function syncMappingsFromBody($templateId, $templateKey, $body)
    {
        if (!$this->tableExists('dms_template_placeholder_mappings')) { return false; }
        $known = array();
        foreach ($this->placeholders() as $p) { $known[(string) ($p['placeholder_key'] ?? '')] = $p; }
        foreach ($this->extractPlaceholders($body) as $ph) {
            $p = isset($known[$ph]) ? $known[$ph] : array();
            $this->saveMapping(array(
                'template_key' => $templateKey,
                'placeholder_key' => $ph,
                'source_module' => (string) ($p['source_module'] ?? ''),
                'source_field' => (string) ($p['source_field'] ?? $ph),
                'fallback_value' => (string) ($p['default_value'] ?? ''),
                'is_required' => !empty($p['is_required']) ? 1 : 0,
                'sort_order' => (int) ($p['sort_order'] ?? 100),
                'status' => 'active',
            ));
        }
        return true;
    }

    protected function createVersionSnapshot($templateId, $templateKey, $name, $body, $css, $versionNo, $status, $summary)
    {
        if (!$this->tableExists('dms_template_versions')) { return false; }
        try {
            if ($status === 'published') { $this->dmsDb()->table('dms_template_versions')->where('template_key', $templateKey)->update(array('is_current' => 0)); }
            $this->dmsDb()->table('dms_template_versions')->insert($this->filterExistingColumns('dms_template_versions', array(
                'template_id' => $templateId,
                'template_key' => $templateKey,
                'version_no' => $versionNo,
                'template_name' => $name,
                'template_body' => $body,
                'preview_css' => $css,
                'placeholder_snapshot_json' => json_encode($this->extractPlaceholders($body)),
                'mapping_snapshot_json' => json_encode($this->mappings($templateKey)),
                'change_summary' => $summary,
                'version_status' => $status,
                'is_current' => $status === 'published' ? 1 : 0,
                'created_by' => $this->currentUserId(),
                'created_by_name' => $this->currentUserName(),
                'created_at' => $this->nowDateTime(),
                'updated_at' => $this->nowDateTime(),
            )));
            return true;
        } catch (\Throwable $e) { return false; }
    }

    protected function nextVersionNo($templateKey)
    {
        if (!$this->tableExists('dms_template_versions')) { return '1.0'; }
        try {
            $count = (int) $this->dmsDb()->table('dms_template_versions')->where('template_key', $templateKey)->countAllResults();
            return '1.' . (string) ($count + 1);
        } catch (\Throwable $e) { return '1.0'; }
    }

    protected function sampleFieldsForTemplate($body, $templateKey)
    {
        $fields = array();
        $placeholderRows = array();
        foreach ($this->placeholders() as $p) { $placeholderRows[(string) ($p['placeholder_key'] ?? '')] = $p; }
        foreach ($this->extractPlaceholders($body) as $ph) {
            $p = isset($placeholderRows[$ph]) ? $placeholderRows[$ph] : array();
            $fields[$ph] = (string) ($p['sample_value'] ?? $p['default_value'] ?? '[' . $ph . ']');
        }
        if (!isset($fields['company_name'])) { $fields['company_name'] = getenv('DMS_COMPANY_NAME') ?: 'Acme Corp'; }
        if (!isset($fields['current_date'])) { $fields['current_date'] = date('d M Y'); }
        return $fields;
    }

    protected function mergeBody($body, array $fields)
    {
        foreach ($fields as $key => $value) {
            $body = str_replace('{{' . $key . '}}', (string) $value, (string) $body);
            $body = str_replace('{{ ' . $key . ' }}', (string) $value, (string) $body);
        }
        return (string) $body;
    }

    protected function wrapPreviewHtml($name, $body, array $fields, $css = '', $header = '', $footer = '', $watermark = 'DRAFT')
    {
        $fieldRows = '';
        foreach ($fields as $k => $v) {
            $fieldRows .= '<tr><th>' . htmlspecialchars((string) $k, ENT_QUOTES, 'UTF-8') . '</th><td>' . htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8') . '</td></tr>';
        }
        return '<!doctype html><html><head><meta charset="utf-8"><title>' . htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') . '</title><style>'
            . 'body{margin:0;background:#f4f6f8;font-family:Arial,Helvetica,sans-serif;color:#1f2937}.page{width:794px;min-height:1123px;margin:24px auto;background:#fff;border:1px solid #e5e7eb;box-shadow:0 20px 60px rgba(15,23,42,.12);padding:52px 58px;box-sizing:border-box;position:relative}.watermark{position:absolute;top:48%;left:50%;transform:translate(-50%,-50%) rotate(-28deg);font-size:72px;color:rgba(100,116,139,.09);font-weight:700;letter-spacing:8px}.head{border-bottom:2px solid #172033;padding-bottom:16px;margin-bottom:28px}.head h1{font-size:24px;margin:0}.docbody{font-size:14px;line-height:1.74;position:relative;z-index:1}.fields{margin-top:30px;border:1px solid #d9e2ec;border-radius:8px;overflow:hidden}.fields h3{font-size:13px;margin:0;padding:10px 12px;background:#f8fafc;border-bottom:1px solid #d9e2ec}table{width:100%;border-collapse:collapse;font-size:12px}th,td{padding:8px 10px;border-bottom:1px solid #eef2f6;text-align:left}th{width:32%;color:#64748b;background:#fbfdff}.foot{margin-top:28px;border-top:1px solid #e5e7eb;padding-top:10px;font-size:12px;color:#64748b}@media print{body{background:#fff}.page{box-shadow:none;margin:0;border:0}}'
            . (string) $css . '</style></head><body><div class="page"><div class="watermark">' . htmlspecialchars((string) $watermark, ENT_QUOTES, 'UTF-8') . '</div><div class="head">'
            . ($header !== '' ? $header : '<h1>' . htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') . '</h1><p>Template Builder Preview</p>')
            . '</div><div class="docbody">' . $body . '</div><div class="fields"><h3>Merge fields used in preview</h3><table>' . $fieldRows . '</table></div><div class="foot">'
            . ($footer !== '' ? $footer : 'Generated by DMS Template Builder') . '</div></div></body></html>';
    }

    protected function slugKey($value)
    {
        $key = strtolower(trim((string) $value));
        $key = preg_replace('/[^a-z0-9]+/', '_', $key);
        $key = trim((string) $key, '_');
        return $key !== '' ? $key : 'template_' . date('YmdHis');
    }

    protected function uniqueKey($base)
    {
        $key = $base;
        $i = 1;
        while ($this->tableExists('dms_templates') && $this->dmsDb()->table('dms_templates')->where('template_key', $key)->countAllResults() > 0) {
            $i++;
            $key = $base . '_' . $i;
        }
        return $key;
    }

    protected function recordEvent($templateId, $templateKey, $eventType, $title, array $payload)
    {
        if (!$this->tableExists('dms_template_events')) { return false; }
        try {
            $this->dmsDb()->table('dms_template_events')->insert(array(
                'template_id' => $templateId > 0 ? (int) $templateId : null,
                'template_key' => (string) $templateKey,
                'event_type' => (string) $eventType,
                'event_title' => (string) $title,
                'event_payload_json' => json_encode($payload),
                'performed_by' => $this->currentUserId(),
                'performed_by_name' => $this->currentUserName(),
                'ip_address' => $this->requestIpAddress(),
                'user_agent' => $this->requestUserAgent(),
                'created_at' => $this->nowDateTime(),
            ));
            return true;
        } catch (\Throwable $e) { return false; }
    }

    protected function fallbackTemplateRows()
    {
        $rows = array();
        foreach ($this->getDocumentTemplateCatalog() as $i => $item) {
            $rows[] = array(
                'id' => $i + 1,
                'template_key' => (string) $item['key'],
                'key' => (string) $item['key'],
                'template_name' => (string) $item['name'],
                'name' => (string) $item['name'],
                'document_type' => (string) $item['name'],
                'type' => (string) $item['name'],
                'module_name' => (string) $item['module'],
                'module' => (string) $item['module'],
                'dept' => (string) $item['module'],
                'version' => '1.0',
                'status' => 'active',
                'createdBy' => 'System',
                'updated' => '',
                'template_body' => '',
            );
        }
        return $rows;
    }

    protected function fallbackPlaceholders()
    {
        return array(
            array('placeholder_key' => 'company_name', 'placeholder_label' => 'Company Name', 'placeholder_group' => 'Company', 'sample_value' => 'Acme Corp', 'is_required' => 1),
            array('placeholder_key' => 'current_date', 'placeholder_label' => 'Current Date', 'placeholder_group' => 'System', 'sample_value' => date('d M Y'), 'is_required' => 1),
            array('placeholder_key' => 'employee_name', 'placeholder_label' => 'Employee Name', 'placeholder_group' => 'HRMS', 'sample_value' => 'Ramesh Kumar', 'is_required' => 1),
            array('placeholder_key' => 'designation', 'placeholder_label' => 'Designation', 'placeholder_group' => 'HRMS', 'sample_value' => 'Software Engineer', 'is_required' => 1),
        );
    }
}
