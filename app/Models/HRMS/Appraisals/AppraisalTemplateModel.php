<?php

namespace App\Models\HRMS\Appraisals;

use Throwable;

/**
 * Appraisal template/question/KRA domain model.
 *
 * Phase 2B-2 physically owns template CRUD, sections, questions, question bank,
 * KRA library, template applicability, clone/version lineage and lock-after-use
 * checks. It temporarily extends AppraisalBaseModel only for shared protected
 * DB/audit primitives while the remaining appraisal domains are split.
 *
 * PHP 7.4 compatible.
 */
class AppraisalTemplateModel extends AppraisalBaseModel
{
    private function templateUsageInfo($brandId, int $templateId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $templateId <= 0 || !$this->hasTable($this->tables['cycles'])) {
            return array('is_locked' => false, 'cycle_count' => 0, 'cycle_names' => array());
        }
        $rows = $this->fetchAll(
            "SELECT id, cycle_name, status, published_at FROM {$this->tables['cycles']} WHERE brand_id = ? AND template_id = ? AND (published_at IS NOT NULL OR status NOT IN ('draft','cancelled')) ORDER BY id DESC LIMIT 20",
            array($brandId, $templateId)
        );
        return array(
            'is_locked' => !empty($rows),
            'cycle_count' => count($rows),
            'cycle_names' => array_values(array_filter(array_map(function ($row) { return (string) ($row['cycle_name'] ?? ''); }, $rows))),
        );
    }

    private function assertTemplateEditable($brandId, int $templateId): void
    {
        $usage = $this->templateUsageInfo($brandId, $templateId);
        if (!empty($usage['is_locked'])) {
            $name = !empty($usage['cycle_names'][0]) ? (string) $usage['cycle_names'][0] : 'a published cycle';
            throw new \RuntimeException('This template is locked because it is used by ' . $name . '. Clone it to create an editable version.');
        }
    }

    public function cloneTemplate($brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->runInAppraisalTransaction(function () use ($brandId, $actorUserId, $payload, $meta) {
            $sourceId = (int) ($payload['template_id'] ?? ($payload['id'] ?? 0));
            if ($sourceId <= 0) { throw new \RuntimeException('Select a template to clone.'); }
            $source = $this->fetchOne("SELECT * FROM {$this->tables['templates']} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $sourceId));
            if (empty($source)) { throw new \RuntimeException('Template was not found.'); }
            $now = date('Y-m-d H:i:s');
            $name = $this->cleanString($payload['template_name'] ?? ((string) $source['template_name'] . ' — Copy'), 180);
            $code = $this->cleanString($payload['template_code'] ?? '', 80);
            if ($code === '') { $code = $this->generateTemplateCode($brandId); }
            $data = array(
                'brand_id'=>$brandId,
                'template_code'=>$code,
                'template_name'=>$name,
                'description'=>(string) ($source['description'] ?? ''),
                'applies_to_json'=>(string) ($source['applies_to_json'] ?? '{}'),
                'rating_scale_json'=>(string) ($source['rating_scale_json'] ?? '{}'),
                'default_weight_json'=>(string) ($source['default_weight_json'] ?? '{}'),
                'status'=>'draft',
                'created_by_user_id'=>$actorUserId > 0 ? $actorUserId : null,
                'created_at'=>$now,
                'updated_at'=>$now,
            );
            if ($this->hasAppraisalColumn($this->tables['templates'], 'cloned_from_template_id')) { $data['cloned_from_template_id'] = $sourceId; }
            if ($this->hasAppraisalColumn($this->tables['templates'], 'version_no')) { $data['version_no'] = max(1, (int) ($source['version_no'] ?? 1) + 1); }
            if ($this->hasAppraisalColumn($this->tables['templates'], 'is_locked')) { $data['is_locked'] = 0; }
            $newId = $this->dbInsertRow($this->tables['templates'], $data);
            if ($newId <= 0) { throw new \RuntimeException('Unable to create template clone.'); }

            if ($this->hasTable($this->tables['template_sections'])) {
                $sections = $this->fetchAll("SELECT * FROM {$this->tables['template_sections']} WHERE brand_id = ? AND template_id = ? ORDER BY sort_order, id", array($brandId, $sourceId));
                foreach ($sections as $section) {
                    unset($section['id']);
                    $section['template_id'] = $newId;
                    $section['created_at'] = $now;
                    $section['updated_at'] = $now;
                    $this->dbInsertRow($this->tables['template_sections'], $section);
                }
            }
            $questionRows = $this->fetchAll(
                "SELECT tq.*, q.question_key, q.question_text, q.question_type, q.options_json, q.status AS question_status FROM {$this->tables['template_questions']} tq INNER JOIN {$this->tables['questions']} q ON q.id = tq.question_id AND q.brand_id = tq.brand_id WHERE tq.brand_id = ? AND tq.template_id = ? ORDER BY tq.sort_order, tq.id",
                array($brandId, $sourceId)
            );
            foreach ($questionRows as $question) {
                $newQuestionId = $this->dbInsertRow($this->tables['questions'], array(
                    'brand_id'=>$brandId,
                    'question_key'=>$this->generateQuestionKey($brandId),
                    'question_text'=>(string) ($question['question_text'] ?? ''),
                    'question_type'=>(string) ($question['question_type'] ?? 'text'),
                    'options_json'=>(string) ($question['options_json'] ?? '[]'),
                    'status'=>(string) ($question['question_status'] ?? 'active'),
                    'created_by_user_id'=>$actorUserId > 0 ? $actorUserId : null,
                    'created_at'=>$now,
                    'updated_at'=>$now,
                ));
                $this->dbInsertRow($this->tables['template_questions'], array(
                    'brand_id'=>$brandId,
                    'template_id'=>$newId,
                    'question_id'=>$newQuestionId,
                    'section_name'=>(string) ($question['section_name'] ?? 'General'),
                    'audience'=>(string) ($question['audience'] ?? 'all'),
                    'is_required'=>(int) ($question['is_required'] ?? 1),
                    'weight_pct'=>(float) ($question['weight_pct'] ?? 0),
                    'sort_order'=>(int) ($question['sort_order'] ?? 0),
                    'created_at'=>$now,
                ));
            }
            $detail = $this->getTemplateDetail($brandId, $newId);
            $this->writeAppraisalAudit($brandId, $actorUserId, 'appraisal_template.cloned', array('source_template_id'=>$sourceId), $detail ?: array(), $meta);
            return $detail ?: array();
        });
    }

    public function getTemplatePageData($brandId, array $filters = [], array $viewerContext = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $schema = $this->templateSchemaStatus();
        $canManage = $this->viewerCanManageTemplates($viewerContext);
        $lookups = $this->getLookups($brandId);

        if (!$schema['schema_ready']) {
            return array(
                'schema_ready' => false,
                'missing_tables' => $schema['missing_tables'],
                'filters' => $this->normalizeTemplateFilters($filters),
                'summary' => $this->emptyTemplateSummary(),
                'templates' => array(),
                'selected_template' => null,
                'lookups' => $lookups,
                'can_manage' => $canManage,
                'enterprise_config' => $this->enterpriseTemplateConfig($brandId),
                'enterprise_schema' => $this->enterpriseTemplateSchemaStatus(),
                'question_bank' => array(),
                'kra_library' => array(),
            );
        }

        $filters = $this->normalizeTemplateFilters($filters);
        $templates = $this->fetchTemplateRows($brandId, $filters);
        $selectedId = (int) ($filters['template_id'] ?? 0);
        if ($selectedId <= 0 && !empty($templates[0]['id'])) {
            $selectedId = (int) $templates[0]['id'];
        }

        return array(
            'schema_ready' => true,
            'missing_tables' => array(),
            'filters' => $filters,
            'summary' => $this->templateSummary($brandId),
            'templates' => $templates,
            'selected_template' => $selectedId > 0 ? $this->getTemplateDetail($brandId, $selectedId) : null,
            'lookups' => $lookups,
            'can_manage' => $canManage,
            'enterprise_config' => $this->enterpriseTemplateConfig($brandId),
            'enterprise_schema' => $this->enterpriseTemplateSchemaStatus(),
            'question_bank' => $this->fetchQuestionBankRows($brandId, $filters),
            'kra_library' => $this->fetchKraLibraryRows($brandId, $filters),
        );
    }

    public function getTemplateDetail($brandId, int $templateId): ?array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $templateId = (int) $templateId;
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $templateId <= 0 || !$this->templateSchemaStatus()['schema_ready']) {
            return null;
        }

        $templates = $this->tables['templates'];
        $questions = $this->tables['questions'];
        $templateQuestions = $this->tables['template_questions'];
        $cycles = $this->tables['cycles'];
        $cycleExpr = $this->hasTable($cycles)
            ? "(SELECT COUNT(*) FROM {$cycles} c WHERE c.brand_id = t.brand_id AND c.template_id = t.id AND c.status <> 'cancelled')"
            : "0";

        $row = $this->fetchOne(
            "SELECT t.*, {$cycleExpr} AS used_in_cycles
             FROM {$templates} t
             WHERE t.brand_id = ? AND t.id = ?
             LIMIT 1",
            array($brandId, $templateId)
        );

        if (empty($row)) {
            return null;
        }

        $row = $this->formatTemplateRow($row);
        $row = $this->enrichTemplateEnterprisePlan($brandId, $row);
        $enterpriseSections = $this->fetchTemplateSectionRows($brandId, $templateId);
        $questionRows = $this->fetchAll(
            "SELECT tq.id AS template_question_id, tq.section_name, tq.audience, tq.is_required, tq.weight_pct, tq.sort_order,
                    q.id AS question_id, q.question_key, q.question_text, q.question_type, q.options_json, q.status AS question_status
             FROM {$templateQuestions} tq
             INNER JOIN {$questions} q ON q.id = tq.question_id AND q.brand_id = tq.brand_id
             WHERE tq.brand_id = ? AND tq.template_id = ?
             ORDER BY tq.sort_order ASC, tq.id ASC",
            array($brandId, $templateId)
        );

        $sections = array();
        $totalWeight = 0.0;
        foreach ($questionRows as $index => $question) {
            $section = trim((string) ($question['section_name'] ?? 'General'));
            if ($section === '') {
                $section = 'General';
            }
            $formatted = $this->formatTemplateQuestionRow($question);
            $formatted['row_no'] = $index + 1;
            $totalWeight += (float) ($formatted['weight_pct'] ?? 0);
            if (!isset($sections[$section])) {
                $sections[$section] = array(
                    'section_name' => $section,
                    'question_count' => 0,
                    'total_weight' => 0.0,
                    'questions' => array(),
                );
            }
            $sections[$section]['questions'][] = $formatted;
            $sections[$section]['question_count']++;
            $sections[$section]['total_weight'] = round($sections[$section]['total_weight'] + (float) ($formatted['weight_pct'] ?? 0), 2);
        }

        $sections = $this->mergeEnterpriseTemplateSections($enterpriseSections, $sections);
        $row['questions'] = array_values($this->arrayFlattenQuestions($sections));
        $row['sections'] = array_values($sections);
        $row['enterprise_sections'] = array_values($enterpriseSections);
        $row['question_count'] = count($questionRows);
        $row['total_weight'] = round($totalWeight, 2);
        $row['section_count'] = count($row['sections']);

        return $row;
    }

    public function saveTemplate($brandId, int $actorUserId, array $payload, array $meta = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $actorUserId = (int) $actorUserId;
        $templates = $this->tables['templates'];
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            throw new \RuntimeException('Invalid HRMS brand context.');
        }
        if (!$this->templateSchemaStatus()['schema_ready']) {
            throw new \RuntimeException('Appraisal template tables are not installed. Run the appraisal workflow schema SQL first.');
        }

        $templateId = (int) ($payload['id'] ?? ($payload['template_id'] ?? 0));
        $name = $this->cleanString($payload['template_name'] ?? '', 180);
        if ($name === '') {
            throw new \RuntimeException('Template name is required.');
        }

        $status = $this->templateStatus($payload['status'] ?? 'draft');
        $description = $this->cleanString($payload['description'] ?? '', 500);
        $appliesTo = $this->sanitizeTemplateAppliesTo($payload['applies_to'] ?? array());
        $weight = $this->sanitizeTemplateDefaultWeight($payload['default_weight'] ?? array());
        $ratingScale = $this->sanitizeTemplateRatingScale($payload['rating_scale'] ?? array());
        $code = $this->cleanString($payload['template_code'] ?? '', 80);
        if ($code === '') {
            $code = $this->generateTemplateCode($brandId);
        }

        $existing = null;
        if ($templateId > 0) {
            $existing = $this->fetchOne(
                "SELECT * FROM {$templates} WHERE brand_id = ? AND id = ? LIMIT 1",
                array($brandId, $templateId)
            );
            if (empty($existing)) {
                throw new \RuntimeException('Template not found.');
            }
            $this->assertTemplateEditable($brandId, $templateId);
        }

        $duplicate = $this->fetchOne(
            "SELECT id FROM {$templates} WHERE brand_id = ? AND template_code = ? AND id <> ? LIMIT 1",
            array($brandId, $code, $templateId)
        );
        if (!empty($duplicate['id'])) {
            throw new \RuntimeException('Template code already exists. Please use another code.');
        }

        $now = date('Y-m-d H:i:s');
        $data = array(
            'brand_id' => $brandId,
            'template_code' => $code,
            'template_name' => $name,
            'description' => $description,
            'applies_to_json' => $this->encodeJson($appliesTo),
            'rating_scale_json' => $this->encodeJson($ratingScale),
            'default_weight_json' => $this->encodeJson($weight),
            'status' => $status,
            'updated_at' => $now,
        );

        if ($templateId > 0) {
            $this->dbUpdateRow($templates, $data, array('brand_id' => $brandId, 'id' => $templateId));
        } else {
            $data['created_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
            $data['created_at'] = $now;
            $templateId = (int) $this->dbInsertRow($templates, $data);
        }

        $detail = $this->getTemplateDetail($brandId, $templateId);
        $this->writeAppraisalAudit($brandId, $actorUserId, 'appraisal_template.saved', $existing, $detail ?: array(), $meta);
        return $detail ?: array();
    }

    public function saveTemplateQuestion($brandId, int $actorUserId, array $payload, array $meta = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $actorUserId = (int) $actorUserId;
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            throw new \RuntimeException('Invalid HRMS brand context.');
        }
        if (!$this->templateSchemaStatus()['schema_ready']) {
            throw new \RuntimeException('Appraisal template tables are not installed. Run the appraisal workflow schema SQL first.');
        }

        $templates = $this->tables['templates'];
        $questions = $this->tables['questions'];
        $templateQuestions = $this->tables['template_questions'];
        $templateId = (int) ($payload['template_id'] ?? 0);
        $templateQuestionId = (int) ($payload['template_question_id'] ?? ($payload['id'] ?? 0));

        $template = $this->fetchOne(
            "SELECT id FROM {$templates} WHERE brand_id = ? AND id = ? LIMIT 1",
            array($brandId, $templateId)
        );
        if (empty($template['id'])) {
            throw new \RuntimeException('Select a valid template before adding questions.');
        }
        $this->assertTemplateEditable($brandId, $templateId);

        $questionText = $this->cleanString($payload['question_text'] ?? '', 1200);
        if ($questionText === '') {
            throw new \RuntimeException('Question text is required.');
        }

        $questionType = $this->templateQuestionType($payload['question_type'] ?? 'text');
        $sectionName = $this->cleanString($payload['section_name'] ?? 'General', 150);
        if ($sectionName === '') {
            $sectionName = 'General';
        }
        $audience = $this->templateQuestionAudience($payload['audience'] ?? 'all');
        $isRequired = $this->truthyInt($payload['is_required'] ?? 1);
        $weightPct = $this->decimalBetween($payload['weight_pct'] ?? 0, 0, 100);
        $sortOrder = $this->intBetween($payload['sort_order'] ?? 0, 0, 9999);
        $options = $this->sanitizeQuestionOptions($payload['options'] ?? ($payload['options_text'] ?? ''), $this->sanitizeQuestionMeta($payload));
        $now = date('Y-m-d H:i:s');
        $old = null;
        $questionId = 0;

        if ($templateQuestionId > 0) {
            $old = $this->fetchOne(
                "SELECT tq.*, q.question_text, q.question_type, q.options_json, q.question_key
                 FROM {$templateQuestions} tq
                 INNER JOIN {$questions} q ON q.id = tq.question_id AND q.brand_id = tq.brand_id
                 WHERE tq.brand_id = ? AND tq.template_id = ? AND tq.id = ?
                 LIMIT 1",
                array($brandId, $templateId, $templateQuestionId)
            );
            if (empty($old)) {
                throw new \RuntimeException('Question row not found.');
            }
            $questionId = (int) ($old['question_id'] ?? 0);
        }

        if ($questionId <= 0) {
            $questionKey = $this->generateQuestionKey($brandId);
            $questionId = (int) $this->dbInsertRow($questions, array(
                'brand_id' => $brandId,
                'question_key' => $questionKey,
                'question_text' => $questionText,
                'question_type' => $questionType,
                'options_json' => $this->encodeJson($options),
                'status' => 'active',
                'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'created_at' => $now,
                'updated_at' => $now,
            ));
            $templateQuestionId = (int) $this->dbInsertRow($templateQuestions, array(
                'brand_id' => $brandId,
                'template_id' => $templateId,
                'question_id' => $questionId,
                'section_name' => $sectionName,
                'audience' => $audience,
                'is_required' => $isRequired,
                'weight_pct' => $weightPct,
                'sort_order' => $sortOrder,
                'created_at' => $now,
            ));
        } else {
            $this->dbUpdateRow($questions, array(
                'question_text' => $questionText,
                'question_type' => $questionType,
                'options_json' => $this->encodeJson($options),
                'status' => 'active',
                'updated_at' => $now,
            ), array('brand_id' => $brandId, 'id' => $questionId));
            $this->dbUpdateRow($templateQuestions, array(
                'section_name' => $sectionName,
                'audience' => $audience,
                'is_required' => $isRequired,
                'weight_pct' => $weightPct,
                'sort_order' => $sortOrder,
            ), array('brand_id' => $brandId, 'template_id' => $templateId, 'id' => $templateQuestionId));
        }

        if ($this->truthyInt($payload['save_to_bank'] ?? 0) === 1 && $this->hasTable($this->tables['question_bank'])) {
            try {
                $bankPayload = $payload;
                $bankPayload['default_weight_pct'] = $weightPct;
                $this->saveQuestionBankItem($brandId, $actorUserId, $bankPayload, $meta);
            } catch (Throwable $e) {
                // Template question must stay saved even if reusable bank copy fails.
            }
        }

        $detail = $this->getTemplateDetail($brandId, $templateId);
        $this->writeAppraisalAudit($brandId, $actorUserId, 'appraisal_template_question.saved', $old, array('template_question_id' => $templateQuestionId, 'template' => $detail), $meta);
        return $detail ?: array();
    }

    public function deleteTemplateQuestion($brandId, int $actorUserId, array $payload, array $meta = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $actorUserId = (int) $actorUserId;
        $templateId = (int) ($payload['template_id'] ?? 0);
        $templateQuestionId = (int) ($payload['template_question_id'] ?? ($payload['id'] ?? 0));
        $templateQuestions = $this->tables['template_questions'];
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $templateId <= 0 || $templateQuestionId <= 0) {
            throw new \RuntimeException('Invalid template question delete request.');
        }
        if (!$this->hasTable($templateQuestions)) {
            throw new \RuntimeException('Template question table is not installed.');
        }
        $this->assertTemplateEditable($brandId, $templateId);

        $old = $this->fetchOne(
            "SELECT * FROM {$templateQuestions} WHERE brand_id = ? AND template_id = ? AND id = ? LIMIT 1",
            array($brandId, $templateId, $templateQuestionId)
        );
        if (empty($old)) {
            throw new \RuntimeException('Question row not found.');
        }

        $this->dbDeleteRow($templateQuestions, array('brand_id' => $brandId, 'template_id' => $templateId, 'id' => $templateQuestionId));

        $detail = $this->getTemplateDetail($brandId, $templateId);
        $this->writeAppraisalAudit($brandId, $actorUserId, 'appraisal_template_question.deleted', $old, array('template_id' => $templateId), $meta);
        return $detail ?: array();
    }

    private function templateSchemaStatus(): array
    {
        $required = array('templates', 'questions', 'template_questions');
        $missing = array();
        foreach ($required as $key) {
            if (!$this->hasTable($this->tables[$key])) {
                $missing[] = $this->tables[$key];
            }
        }
        return array('schema_ready' => empty($missing), 'missing_tables' => $missing);
    }

    private function normalizeTemplateFilters(array $filters): array
    {
        $status = $this->cleanString($filters['status'] ?? 'all', 30);
        $allowedStatus = array('all', 'draft', 'active', 'inactive', 'archived');
        if (!in_array($status, $allowedStatus, true)) {
            $status = 'all';
        }
        $questionType = $this->cleanString($filters['question_type'] ?? 'all', 40);
        $allowedTypes = array('all', 'rating_5', 'rating_10', 'text', 'yes_no', 'dropdown', 'kra', 'goal', 'competency', 'numeric', 'evidence', 'attendance', 'behavior', 'leadership', 'manager_only', 'hr_only');
        if (!in_array($questionType, $allowedTypes, true)) {
            $questionType = 'all';
        }
        return array(
            'q' => $this->cleanString($filters['q'] ?? ($filters['search'] ?? ''), 120),
            'status' => $status,
            'question_type' => $questionType,
            'template_id' => (int) ($filters['template_id'] ?? 0),
        );
    }

    private function fetchTemplateRows($brandId, array $filters): array
    {
        $templates = $this->tables['templates'];
        $questions = $this->tables['questions'];
        $templateQuestions = $this->tables['template_questions'];
        $cycles = $this->tables['cycles'];
        $cycleExpr = $this->hasTable($cycles)
            ? "(SELECT COUNT(*) FROM {$cycles} c WHERE c.brand_id = t.brand_id AND c.template_id = t.id AND c.status <> 'cancelled')"
            : "0";
        $where = array('t.brand_id = ?');
        $params = array(\App\Services\HRMS\FactorOrganizationKey::id($brandId));
        if (($filters['status'] ?? 'all') !== 'all') {
            $where[] = 't.status = ?';
            $params[] = (string) $filters['status'];
        }
        if (($filters['q'] ?? '') !== '') {
            $where[] = '(t.template_name LIKE ? OR t.template_code LIKE ? OR t.description LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if (($filters['question_type'] ?? 'all') !== 'all') {
            $where[] = "EXISTS (SELECT 1 FROM {$templateQuestions} tq2 INNER JOIN {$questions} q2 ON q2.id = tq2.question_id AND q2.brand_id = tq2.brand_id WHERE tq2.template_id = t.id AND tq2.brand_id = t.brand_id AND q2.question_type = ?)";
            $params[] = (string) $filters['question_type'];
        }

        $sql = "SELECT t.*, COUNT(tq.id) AS question_count, COALESCE(SUM(tq.weight_pct), 0) AS total_weight, {$cycleExpr} AS used_in_cycles
                FROM {$templates} t
                LEFT JOIN {$templateQuestions} tq ON tq.template_id = t.id AND tq.brand_id = t.brand_id
                WHERE " . implode(' AND ', $where) . "
                GROUP BY t.id
                ORDER BY FIELD(t.status, 'active', 'draft', 'inactive', 'archived'), t.updated_at DESC, t.id DESC
                LIMIT 120";

        $rows = $this->fetchAll($sql, $params);
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->formatTemplateRow($row);
        }
        return $out;
    }

    private function formatTemplateRow(array $row): array
    {
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['question_count'] = (int) ($row['question_count'] ?? 0);
        $row['total_weight'] = round((float) ($row['total_weight'] ?? 0), 2);
        $row['used_in_cycles'] = (int) ($row['used_in_cycles'] ?? 0);
        $row['cloned_from_template_id'] = (int) ($row['cloned_from_template_id'] ?? 0);
        $row['version_no'] = max(1, (int) ($row['version_no'] ?? 1));
        $row['applies_to'] = $this->decodeJsonArray($row['applies_to_json'] ?? '');
        $row['rating_scale'] = $this->decodeJsonArray($row['rating_scale_json'] ?? '');
        $row['default_weight'] = $this->decodeJsonArray($row['default_weight_json'] ?? '');
        $row['updated_label'] = !empty($row['updated_at']) ? date('M d, Y h:i A', strtotime((string) $row['updated_at'])) : (!empty($row['created_at']) ? date('M d, Y h:i A', strtotime((string) $row['created_at'])) : 'Not updated');
        $row['status_label'] = ucwords(str_replace('_', ' ', (string) ($row['status'] ?? 'draft')));
        $usage = $row['id'] > 0 ? $this->templateUsageInfo(\App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? ''), $row['id']) : array('is_locked' => false, 'cycle_names' => array(), 'cycle_count' => 0);
        $row['is_locked'] = !empty($row['is_locked']) || !empty($usage['is_locked']);
        $row['locked_cycle_names'] = $usage['cycle_names'] ?? array();
        $row['locked_cycle_count'] = (int) ($usage['cycle_count'] ?? 0);
        $row['lock_reason'] = $row['is_locked']
            ? ('Locked — in use by ' . (!empty($row['locked_cycle_names']) ? implode(', ', array_slice($row['locked_cycle_names'], 0, 3)) : 'a published cycle'))
            : '';
        return $row;
    }

    private function formatTemplateQuestionRow(array $row): array
    {
        $decodedOptions = $this->decodeTemplateQuestionOptions($row['options_json'] ?? '');
        $meta = $decodedOptions['meta'];
        $sectionType = $this->cleanString($meta['section_type'] ?? $this->inferSectionTypeFromQuestionType($row['question_type'] ?? 'text'), 80);
        return array(
            'template_question_id' => (int) ($row['template_question_id'] ?? 0),
            'question_id' => (int) ($row['question_id'] ?? 0),
            'question_key' => (string) ($row['question_key'] ?? ''),
            'section_name' => (string) ($row['section_name'] ?? 'General'),
            'section_type' => $sectionType,
            'section_type_label' => $this->labelText($sectionType),
            'audience' => (string) ($row['audience'] ?? 'all'),
            'audience_label' => ucwords(str_replace('_', ' ', (string) ($row['audience'] ?? 'all'))),
            'is_required' => (int) ($row['is_required'] ?? 1),
            'weight_pct' => round((float) ($row['weight_pct'] ?? 0), 2),
            'sort_order' => (int) ($row['sort_order'] ?? 0),
            'question_text' => (string) ($row['question_text'] ?? ''),
            'question_type' => (string) ($row['question_type'] ?? 'text'),
            'question_type_label' => ucwords(str_replace('_', ' ', (string) ($row['question_type'] ?? 'text'))),
            'options' => $decodedOptions['choices'],
            'meta' => $meta,
            'evidence_required' => (int) ($meta['evidence_required'] ?? 0),
            'question_status' => (string) ($row['question_status'] ?? 'active'),
        );
    }

    private function arrayFlattenQuestions(array $sections): array
    {
        $out = array();
        foreach ($sections as $section) {
            foreach (($section['questions'] ?? array()) as $question) {
                $out[] = $question;
            }
        }
        return $out;
    }

    private function templateSummary($brandId): array
    {
        $templates = $this->tables['templates'];
        $questions = $this->tables['questions'];
        $templateQuestions = $this->tables['template_questions'];
        $cycles = $this->tables['cycles'];
        $summary = $this->emptyTemplateSummary();
        if (!$this->templateSchemaStatus()['schema_ready']) {
            return $summary;
        }
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total_templates,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_templates,
                    SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) AS draft_templates,
                    SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) AS inactive_templates
             FROM {$templates}
             WHERE brand_id = ?",
            array($brandId)
        );
        $questionRow = $this->fetchOne(
            "SELECT COUNT(DISTINCT q.id) AS total_questions
             FROM {$questions} q
             INNER JOIN {$templateQuestions} tq ON tq.question_id = q.id AND tq.brand_id = q.brand_id
             WHERE q.brand_id = ?",
            array($brandId)
        );
        $summary['total_templates'] = (int) ($row['total_templates'] ?? 0);
        $summary['active_templates'] = (int) ($row['active_templates'] ?? 0);
        $summary['draft_templates'] = (int) ($row['draft_templates'] ?? 0);
        $summary['inactive_templates'] = (int) ($row['inactive_templates'] ?? 0);
        $summary['total_questions'] = (int) ($questionRow['total_questions'] ?? 0);
        if ($this->hasTable($cycles)) {
            $cycleRow = $this->fetchOne(
                "SELECT COUNT(*) AS used_in_cycles FROM {$cycles} WHERE brand_id = ? AND template_id IS NOT NULL AND status <> 'cancelled'",
                array($brandId)
            );
            $summary['used_in_cycles'] = (int) ($cycleRow['used_in_cycles'] ?? 0);
        }
        if (!empty($this->tables['question_bank']) && $this->hasTable($this->tables['question_bank'])) {
            $bankRow = $this->fetchOne("SELECT COUNT(*) AS c FROM {$this->tables['question_bank']} WHERE brand_id = ? AND status = 'active'", array($brandId));
            $summary['bank_questions'] = (int) ($bankRow['c'] ?? 0);
        }
        if (!empty($this->tables['template_sections']) && $this->hasTable($this->tables['template_sections'])) {
            $sectionRow = $this->fetchOne("SELECT COUNT(*) AS c FROM {$this->tables['template_sections']} WHERE brand_id = ? AND status = 'active'", array($brandId));
            $summary['template_sections'] = (int) ($sectionRow['c'] ?? 0);
        }
        if (!empty($this->tables['kra_library']) && $this->hasTable($this->tables['kra_library'])) {
            $kraRow = $this->fetchOne("SELECT COUNT(*) AS c FROM {$this->tables['kra_library']} WHERE brand_id = ? AND status = 'active'", array($brandId));
            $summary['kra_goals'] = (int) ($kraRow['c'] ?? 0);
        }
        return $summary;
    }

    private function emptyTemplateSummary(): array
    {
        return array(
            'total_templates' => 0,
            'active_templates' => 0,
            'draft_templates' => 0,
            'inactive_templates' => 0,
            'total_questions' => 0,
            'used_in_cycles' => 0,
            'bank_questions' => 0,
            'template_sections' => 0,
            'kra_goals' => 0,
        );
    }

    private function sanitizeTemplateAppliesTo($value): array
    {
        if (!is_array($value)) {
            $value = array();
        }
        return array(
            'department_ids' => $this->positiveIntList($value['department_ids'] ?? array()),
            'designation_ids' => $this->positiveIntList($value['designation_ids'] ?? array()),
            'employee_types' => $this->cleanStringList($value['employee_types'] ?? array(), 60),
            'user_types' => $this->cleanStringList($value['user_types'] ?? array(), 60),
            'employment_types' => $this->cleanStringList($value['employment_types'] ?? array(), 60),
            'employment_stages' => $this->cleanStringList($value['employment_stages'] ?? array(), 60),
            'job_levels' => $this->cleanStringList($value['job_levels'] ?? array(), 80),
            'role_groups' => $this->cleanStringList($value['role_groups'] ?? array(), 80),
        );
    }

    private function sanitizeTemplateDefaultWeight($value): array
    {
        if (!is_array($value)) {
            $value = array();
        }
        $sectionWeights = array();
        $rawSectionWeights = is_array($value['section_weights'] ?? null) ? $value['section_weights'] : array();
        foreach ($rawSectionWeights as $key => $weight) {
            $cleanKey = $this->cleanString($key, 80);
            if ($cleanKey !== '') {
                $sectionWeights[$cleanKey] = $this->decimalBetween($weight, 0, 100);
            }
        }
        $sectionPlan = array();
        $rawPlan = is_array($value['section_plan'] ?? null) ? $value['section_plan'] : array();
        foreach ($rawPlan as $row) {
            if (!is_array($row)) { continue; }
            $key = $this->cleanString($row['key'] ?? '', 80);
            $label = $this->cleanString($row['label'] ?? '', 140);
            if ($key === '' && $label === '') { continue; }
            if ($key === '') { $key = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $label)); }
            $sectionPlan[] = array(
                'key' => $key,
                'label' => $label !== '' ? $label : $this->labelText($key),
                'weight' => $this->decimalBetween($row['weight'] ?? ($sectionWeights[$key] ?? 0), 0, 100),
                'audience' => $this->templateQuestionAudience($row['audience'] ?? 'all'),
                'required' => $this->truthyInt($row['required'] ?? 1),
                'scoring_mode' => $this->cleanString($row['scoring_mode'] ?? 'rating', 80),
            );
        }
        return array(
            'self_review' => $this->decimalBetween($value['self_review'] ?? 15, 0, 100),
            'manager_review' => $this->decimalBetween($value['manager_review'] ?? 40, 0, 100),
            'kra_target' => $this->decimalBetween($value['kra_target'] ?? 25, 0, 100),
            'attendance' => $this->decimalBetween($value['attendance'] ?? 10, 0, 100),
            'behavior' => $this->decimalBetween($value['behavior'] ?? 5, 0, 100),
            'hr_calibration' => $this->decimalBetween($value['hr_calibration'] ?? 5, 0, 100),
            'weight_profile_key' => $this->cleanString($value['weight_profile_key'] ?? 'general_staff', 80),
            'section_weights' => $sectionWeights,
            'section_plan' => $sectionPlan,
            'score_formula_note' => $this->cleanString($value['score_formula_note'] ?? '', 500),
        );
    }

    private function sanitizeTemplateRatingScale($value): array
    {
        if (!is_array($value)) {
            $value = array();
        }
        $type = (string) ($value['type'] ?? 'rating_5');
        $type = in_array($type, array('rating_5', 'rating_10'), true) ? $type : 'rating_5';
        return array(
            'type' => $type,
            'min' => 1,
            'max' => $type === 'rating_10' ? 10 : 5,
            'anchor_source' => $this->cleanString($value['anchor_source'] ?? 'settings', 80),
            'anchor_profile' => $this->cleanString($value['anchor_profile'] ?? 'default', 80),
        );
    }

    private function sanitizeQuestionOptions($value, array $meta = array()): array
    {
        if (is_array($value) && isset($value['choices'])) {
            $parts = $value['choices'];
        } elseif (is_string($value)) {
            $parts = preg_split('/\r\n|\r|\n/', $value);
        } elseif (is_array($value)) {
            $parts = $value;
        } else {
            $parts = array();
        }
        $out = array();
        foreach ($parts as $part) {
            if (is_array($part)) { $part = $part['label'] ?? ''; }
            $part = $this->cleanString($part, 120);
            if ($part !== '' && !in_array($part, $out, true)) {
                $out[] = $part;
            }
        }
        return array('choices' => array_slice($out, 0, 30), 'meta' => $meta);
    }

    private function templateStatus($status): string
    {
        $status = strtolower(trim((string) $status));
        return in_array($status, array('draft', 'active', 'inactive', 'archived'), true) ? $status : 'draft';
    }

    private function templateQuestionType($type): string
    {
        $type = strtolower(trim((string) $type));
        $allowed = array('rating_5', 'rating_10', 'text', 'yes_no', 'dropdown', 'kra', 'goal', 'competency', 'numeric', 'evidence', 'attendance', 'behavior', 'leadership', 'manager_only', 'hr_only');
        return in_array($type, $allowed, true) ? $type : 'text';
    }

    private function templateQuestionAudience($audience): string
    {
        $audience = strtolower(trim((string) $audience));
        return in_array($audience, array('employee', 'manager', 'hr', 'all'), true) ? $audience : 'all';
    }

    private function generateTemplateCode($brandId): string
    {
        $templates = $this->tables['templates'];
        for ($i = 0; $i < 15; $i++) {
            $rand = strtoupper(substr(md5((string) microtime(true) . '-' . mt_rand(1000, 9999)), 0, 6));
            $code = 'APP-TPL-' . date('ymd') . '-' . $rand;
            $row = $this->fetchOne("SELECT id FROM {$templates} WHERE brand_id = ? AND template_code = ? LIMIT 1", array($brandId, $code));
            if (empty($row['id'])) {
                return $code;
            }
        }
        return 'APP-TPL-' . date('ymdHis');
    }

    private function generateQuestionKey($brandId): string
    {
        $questions = $this->tables['questions'];
        for ($i = 0; $i < 15; $i++) {
            $rand = strtoupper(substr(md5((string) microtime(true) . '-Q-' . mt_rand(1000, 9999)), 0, 8));
            $key = 'APPQ-' . date('ymd') . '-' . $rand;
            $row = $this->fetchOne("SELECT id FROM {$questions} WHERE brand_id = ? AND question_key = ? LIMIT 1", array($brandId, $key));
            if (empty($row['id'])) {
                return $key;
            }
        }
        return 'APPQ-' . date('ymdHis');
    }

    private function enterpriseTemplateConfig($brandId): array
    {
        $settings = $this->getWorkflowSettings($brandId);
        $ratingScale = is_array($settings['rating_scale'] ?? null) ? $settings['rating_scale'] : array();
        $weightage = is_array($settings['weightage'] ?? null) ? $settings['weightage'] : array();
        $visibility = is_array($settings['visibility_rules'] ?? null) ? $settings['visibility_rules'] : array();
        $sectionTypes = array();
        foreach ((array) ($weightage['section_types'] ?? array()) as $row) {
            if (!is_array($row) || (int) ($row['active'] ?? 1) !== 1) { continue; }
            $key = $this->cleanString($row['key'] ?? '', 80);
            if ($key === '') { continue; }
            $sectionTypes[] = array(
                'key' => $key,
                'label' => $this->cleanString($row['label'] ?? $this->labelText($key), 140),
                'default_weight' => $this->decimalBetween($row['default_weight'] ?? 0, 0, 100),
                'scoring_mode' => $this->cleanString($row['scoring_mode'] ?? 'rating', 80),
            );
        }
        if (empty($sectionTypes)) {
            $sectionTypes = array(
                array('key' => 'kra_goals', 'label' => 'KRA / Goals', 'default_weight' => 35, 'scoring_mode' => 'target_vs_actual'),
                array('key' => 'competency', 'label' => 'Competency', 'default_weight' => 20, 'scoring_mode' => 'rating'),
                array('key' => 'attendance', 'label' => 'Attendance Evidence', 'default_weight' => 10, 'scoring_mode' => 'system_score'),
                array('key' => 'manager_feedback', 'label' => 'Manager Feedback', 'default_weight' => 15, 'scoring_mode' => 'rating_comment'),
                array('key' => 'hr_calibration', 'label' => 'HR Calibration', 'default_weight' => 10, 'scoring_mode' => 'calibration'),
            );
        }
        return array(
            'rating_anchors' => is_array($ratingScale['anchors'] ?? null) ? $ratingScale['anchors'] : array(),
            'section_types' => $sectionTypes,
            'weight_profiles' => is_array($weightage['profiles'] ?? null) ? $weightage['profiles'] : array(),
            'default_profile_key' => (string) ($weightage['default_profile_key'] ?? 'general_staff'),
            'appraisable_rules' => is_array($visibility['appraisable_rules'] ?? null) ? $visibility['appraisable_rules'] : array(),
            'attendance_rules' => is_array($visibility['attendance_rules'] ?? null) ? $visibility['attendance_rules'] : array(),
        );
    }

    private function enrichTemplateEnterprisePlan($brandId, array $template): array
    {
        $config = $this->enterpriseTemplateConfig($brandId);
        $weight = is_array($template['default_weight'] ?? null) ? $template['default_weight'] : array();
        $plan = is_array($weight['section_plan'] ?? null) ? $weight['section_plan'] : array();
        if (empty($plan)) {
            foreach ((array) ($config['section_types'] ?? array()) as $row) {
                if (!is_array($row)) { continue; }
                $key = $this->cleanString($row['key'] ?? '', 80);
                if ($key === '') { continue; }
                $plan[] = array(
                    'key' => $key,
                    'label' => $this->cleanString($row['label'] ?? $this->labelText($key), 140),
                    'weight' => $this->decimalBetween($row['default_weight'] ?? 0, 0, 100),
                    'audience' => 'all',
                    'required' => 1,
                    'scoring_mode' => $this->cleanString($row['scoring_mode'] ?? 'rating', 80),
                );
            }
        }
        $template['enterprise_config'] = $config;
        $template['section_plan'] = $plan;
        $template['section_plan_total'] = $this->templateSectionPlanTotal($plan);
        $template['weight_profile_key'] = (string) ($weight['weight_profile_key'] ?? ($config['default_profile_key'] ?? 'general_staff'));
        $template['weight_profile_label'] = $this->weightProfileLabel($template['weight_profile_key'], (array) ($config['weight_profiles'] ?? array()));
        return $template;
    }

    private function templateSectionPlanTotal(array $plan): float
    {
        $total = 0.0;
        foreach ($plan as $row) {
            if (is_array($row)) { $total += (float) ($row['weight'] ?? 0); }
        }
        return round($total, 2);
    }

    private function weightProfileLabel(string $key, array $profiles): string
    {
        foreach ($profiles as $profile) {
            if (is_array($profile) && (string) ($profile['profile_key'] ?? '') === $key) {
                return (string) ($profile['profile_name'] ?? $this->labelText($key));
            }
        }
        return $this->labelText($key);
    }

    private function sanitizeQuestionMeta(array $payload): array
    {
        $applicability = is_array($payload['applicability'] ?? null) ? $payload['applicability'] : array();
        return array(
            'section_type' => $this->cleanString($payload['section_type'] ?? $this->inferSectionTypeFromQuestionType($payload['question_type'] ?? 'text'), 80),
            'question_category' => $this->cleanString($payload['question_category'] ?? '', 80),
            'question_bank_category' => $this->cleanString($payload['question_bank_category'] ?? '', 120),
            'bank_question_id' => (int) ($payload['bank_question_id'] ?? 0),
            'kra_id' => (int) ($payload['kra_id'] ?? 0),
            'help_text' => $this->cleanString($payload['help_text'] ?? '', 800),
            'rating_anchor' => $this->cleanString($payload['rating_anchor'] ?? '', 80),
            'response_mode' => in_array(($payload['response_mode'] ?? 'long'), array('short','long'), true) ? (string) $payload['response_mode'] : 'long',
            'max_length' => $this->intBetween($payload['max_length'] ?? 2000, 50, 5000),
            'yes_label' => $this->cleanString($payload['yes_label'] ?? 'Yes', 80),
            'no_label' => $this->cleanString($payload['no_label'] ?? 'No', 80),
            'dropdown_placeholder' => $this->cleanString($payload['dropdown_placeholder'] ?? 'Select an option', 120),
            'visibility_condition' => $this->cleanString($payload['visibility_condition'] ?? '', 500),
            'evidence_required' => $this->truthyInt($payload['evidence_required'] ?? 0),
            'evidence_note_required' => $this->truthyInt($payload['evidence_note_required'] ?? 0),
            'target_label' => $this->cleanString($payload['target_label'] ?? '', 180),
            'measurement_unit' => $this->cleanString($payload['measurement_unit'] ?? '', 80),
            'target_value' => $this->cleanString($payload['target_value'] ?? '', 120),
            'actual_value_mode' => $this->cleanString($payload['actual_value_mode'] ?? '', 80),
            'numeric_comparison' => in_array(($payload['numeric_comparison'] ?? 'higher_better'), array('higher_better','lower_better','target_match','informational'), true) ? (string) $payload['numeric_comparison'] : 'higher_better',
            'attendance_source' => in_array(($payload['attendance_source'] ?? 'system'), array('system','manual_context'), true) ? (string) $payload['attendance_source'] : 'system',
            'attendance_explanation_required' => $this->truthyInt($payload['attendance_explanation_required'] ?? 0),
            'applicability' => array(
                'department_ids' => $this->positiveIntList($applicability['department_ids'] ?? array()),
                'designation_ids' => $this->positiveIntList($applicability['designation_ids'] ?? array()),
                'employee_types' => $this->cleanStringList($applicability['employee_types'] ?? array(), 60),
                'user_types' => $this->cleanStringList($applicability['user_types'] ?? array(), 60),
                'employment_types' => $this->cleanStringList($applicability['employment_types'] ?? array(), 60),
                'employment_stages' => $this->cleanStringList($applicability['employment_stages'] ?? array(), 60),
                'job_levels' => $this->cleanStringList($applicability['job_levels'] ?? array(), 80),
            ),
        );
    }

    private function enterpriseTemplateSchemaStatus(): array
    {
        $required = array('question_bank', 'template_sections', 'kra_library');
        $missing = array();
        foreach ($required as $key) {
            if (empty($this->tables[$key]) || !$this->hasTable($this->tables[$key])) {
                $missing[] = $this->tables[$key] ?? $key;
            }
        }
        return array('schema_ready' => empty($missing), 'missing_tables' => $missing);
    }

    private function fetchQuestionBankRows($brandId, array $filters = array()): array
    {
        $table = $this->tables['question_bank'];
        if (!$this->hasTable($table)) { return array(); }
        $where = array('brand_id = ?', "status = 'active'");
        $params = array(\App\Services\HRMS\FactorOrganizationKey::id($brandId));
        $q = $this->cleanString($filters['q'] ?? '', 120);
        if ($q !== '') {
            $where[] = '(question_text LIKE ? OR bank_key LIKE ? OR category LIKE ? OR section_type LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
        }
        $type = $this->cleanString($filters['question_type'] ?? 'all', 40);
        if ($type !== '' && $type !== 'all') {
            $where[] = 'question_type = ?';
            $params[] = $type;
        }
        $rows = $this->fetchAll(
            "SELECT * FROM {$table} WHERE " . implode(' AND ', $where) . " ORDER BY section_type ASC, sort_order ASC, id ASC LIMIT 120",
            $params
        );
        $out = array();
        foreach ($rows as $row) { $out[] = $this->formatQuestionBankRow($row); }
        return $out;
    }

    private function formatQuestionBankRow(array $row): array
    {
        $options = $this->decodeTemplateQuestionOptions($row['options_json'] ?? '');
        $applicability = $this->decodeJsonArray($row['applicability_json'] ?? '');
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'bank_key' => (string) ($row['bank_key'] ?? ''),
            'section_type' => (string) ($row['section_type'] ?? 'general'),
            'section_type_label' => $this->labelText($row['section_type'] ?? 'general'),
            'category' => (string) ($row['category'] ?? ''),
            'audience' => $this->templateQuestionAudience($row['audience'] ?? 'all'),
            'audience_label' => ucwords(str_replace('_', ' ', (string) ($row['audience'] ?? 'all'))),
            'question_text' => (string) ($row['question_text'] ?? ''),
            'question_type' => (string) ($row['question_type'] ?? 'text'),
            'question_type_label' => ucwords(str_replace('_', ' ', (string) ($row['question_type'] ?? 'text'))),
            'default_weight_pct' => round((float) ($row['default_weight_pct'] ?? 0), 2),
            'rating_anchor' => (string) ($row['rating_anchor'] ?? ''),
            'evidence_required' => (int) ($row['evidence_required'] ?? 0),
            'help_text' => (string) ($row['help_text'] ?? ''),
            'options' => $options['choices'],
            'meta' => $options['meta'],
            'applicability' => $applicability,
            'status' => (string) ($row['status'] ?? 'active'),
        );
    }

    public function saveQuestionBankItem($brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId); $actorUserId = (int) $actorUserId;
        $table = $this->tables['question_bank'];
        if (!$this->hasTable($table)) { throw new \RuntimeException('Question bank table is not installed. Run Form Templates v3 SQL first.'); }
        $id = (int) ($payload['bank_question_id'] ?? ($payload['id'] ?? 0));
        $questionText = $this->cleanString($payload['question_text'] ?? '', 1200);
        if ($questionText === '') { throw new \RuntimeException('Question text is required.'); }
        $questionType = $this->templateQuestionType($payload['question_type'] ?? 'text');
        $sectionType = $this->cleanString($payload['section_type'] ?? $this->inferSectionTypeFromQuestionType($questionType), 80);
        $category = $this->cleanString($payload['category'] ?? ($payload['question_bank_category'] ?? $this->labelText($sectionType)), 120);
        $audience = $this->templateQuestionAudience($payload['audience'] ?? 'all');
        $applicability = is_array($payload['applicability'] ?? null) ? $payload['applicability'] : array();
        $applicability = array(
            'department_ids' => $this->positiveIntList($applicability['department_ids'] ?? array()),
            'designation_ids' => $this->positiveIntList($applicability['designation_ids'] ?? array()),
            'user_types' => $this->cleanStringList($applicability['user_types'] ?? array(), 60),
            'employment_types' => $this->cleanStringList($applicability['employment_types'] ?? array(), 60),
            'employment_stages' => $this->cleanStringList($applicability['employment_stages'] ?? array(), 60),
            'job_levels' => $this->cleanStringList($applicability['job_levels'] ?? array(), 80),
        );
        $options = $this->sanitizeQuestionOptions($payload['options'] ?? ($payload['options_text'] ?? ''), array(
            'section_type' => $sectionType,
            'question_category' => $this->cleanString($payload['question_category'] ?? $category, 80),
            'question_bank_category' => $category,
            'help_text' => $this->cleanString($payload['help_text'] ?? '', 800),
            'rating_anchor' => $this->cleanString($payload['rating_anchor'] ?? '', 80),
            'response_mode' => in_array(($payload['response_mode'] ?? 'long'), array('short','long'), true) ? (string) $payload['response_mode'] : 'long',
            'max_length' => $this->intBetween($payload['max_length'] ?? 2000, 50, 5000),
            'yes_label' => $this->cleanString($payload['yes_label'] ?? 'Yes', 80),
            'no_label' => $this->cleanString($payload['no_label'] ?? 'No', 80),
            'dropdown_placeholder' => $this->cleanString($payload['dropdown_placeholder'] ?? 'Select an option', 120),
            'evidence_required' => $this->truthyInt($payload['evidence_required'] ?? 0),
            'evidence_note_required' => $this->truthyInt($payload['evidence_note_required'] ?? 0),
            'target_label' => $this->cleanString($payload['target_label'] ?? '', 180),
            'measurement_unit' => $this->cleanString($payload['measurement_unit'] ?? '', 80),
            'target_value' => $this->cleanString($payload['target_value'] ?? '', 120),
            'numeric_comparison' => in_array(($payload['numeric_comparison'] ?? 'higher_better'), array('higher_better','lower_better','target_match','informational'), true) ? (string) $payload['numeric_comparison'] : 'higher_better',
            'attendance_source' => in_array(($payload['attendance_source'] ?? 'system'), array('system','manual_context'), true) ? (string) $payload['attendance_source'] : 'system',
            'attendance_explanation_required' => $this->truthyInt($payload['attendance_explanation_required'] ?? 0),
            'applicability' => $applicability,
        ));
        $now = date('Y-m-d H:i:s');
        $old = null;
        if ($id > 0) {
            $old = $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $id));
            if (empty($old)) { throw new \RuntimeException('Question bank row not found.'); }
        }
        $bankKey = $this->cleanString($payload['bank_key'] ?? '', 100);
        if ($bankKey === '') { $bankKey = $this->generateQuestionBankKey($brandId); }
        $data = array(
            'brand_id' => $brandId,
            'bank_key' => $bankKey,
            'section_type' => $sectionType,
            'category' => $category,
            'audience' => $audience,
            'question_text' => $questionText,
            'question_type' => $questionType,
            'default_weight_pct' => $this->decimalBetween($payload['default_weight_pct'] ?? ($payload['weight_pct'] ?? 0), 0, 100),
            'rating_anchor' => $this->cleanString($payload['rating_anchor'] ?? '', 80),
            'evidence_required' => $this->truthyInt($payload['evidence_required'] ?? 0),
            'help_text' => $this->cleanString($payload['help_text'] ?? '', 1000),
            'options_json' => $this->encodeJson($options),
            'applicability_json' => $this->encodeJson($applicability),
            'status' => 'active',
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $now,
        );
        if ($id > 0) {
            $this->dbUpdateRow($table, $data, array('brand_id' => $brandId, 'id' => $id));
        } else {
            $data['created_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
            $data['created_at'] = $now;
            $id = (int) $this->dbInsertRow($table, $data);
        }
        $saved = $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $id));
        $formatted = $this->formatQuestionBankRow($saved ?: array());
        $this->writeAppraisalAudit($brandId, $actorUserId, 'appraisal_question_bank.saved', $old, $formatted, $meta);
        return $formatted;
    }

    public function addQuestionBankToTemplate($brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $bankId = (int) ($payload['bank_question_id'] ?? ($payload['question_bank_id'] ?? 0));
        $table = $this->tables['question_bank'];
        if (!$this->hasTable($table)) { throw new \RuntimeException('Question bank table is not installed.'); }
        $row = $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1", array($brandId, $bankId));
        if (empty($row)) { throw new \RuntimeException('Question bank item not found.'); }
        $bank = $this->formatQuestionBankRow($row);
        $sectionName = $this->cleanString($payload['section_name'] ?? $this->labelText($bank['section_type']), 150);
        $questionPayload = array(
            'template_id' => (int) ($payload['template_id'] ?? 0),
            'question_text' => $bank['question_text'],
            'question_type' => $bank['question_type'],
            'section_name' => $sectionName,
            'section_type' => $bank['section_type'],
            'audience' => $bank['audience'],
            'is_required' => $this->truthyInt($payload['is_required'] ?? 1),
            'weight_pct' => $this->decimalBetween($payload['weight_pct'] ?? $bank['default_weight_pct'], 0, 100),
            'sort_order' => $this->intBetween($payload['sort_order'] ?? 0, 0, 9999),
            'options' => $bank['options'],
            'question_bank_category' => $bank['category'],
            'help_text' => $bank['help_text'],
            'rating_anchor' => $bank['rating_anchor'],
            'evidence_required' => $bank['evidence_required'],
            'question_category' => (string) ($bank['meta']['question_category'] ?? $bank['category'] ?? ''),
            'response_mode' => (string) ($bank['meta']['response_mode'] ?? 'long'),
            'max_length' => (int) ($bank['meta']['max_length'] ?? 2000),
            'yes_label' => (string) ($bank['meta']['yes_label'] ?? 'Yes'),
            'no_label' => (string) ($bank['meta']['no_label'] ?? 'No'),
            'dropdown_placeholder' => (string) ($bank['meta']['dropdown_placeholder'] ?? 'Select an option'),
            'target_label' => (string) ($bank['meta']['target_label'] ?? ''),
            'measurement_unit' => (string) ($bank['meta']['measurement_unit'] ?? ''),
            'target_value' => (string) ($bank['meta']['target_value'] ?? ''),
            'numeric_comparison' => (string) ($bank['meta']['numeric_comparison'] ?? 'higher_better'),
            'evidence_note_required' => (int) ($bank['meta']['evidence_note_required'] ?? 0),
            'attendance_source' => (string) ($bank['meta']['attendance_source'] ?? 'system'),
            'attendance_explanation_required' => (int) ($bank['meta']['attendance_explanation_required'] ?? 0),
            'applicability' => $bank['applicability'],
            'bank_question_id' => $bank['id'],
        );
        $template = $this->saveTemplateQuestion($brandId, $actorUserId, $questionPayload, $meta);
        $this->writeAppraisalAudit($brandId, $actorUserId, 'appraisal_question_bank.added_to_template', array(), array('bank_question_id' => $bankId, 'template_id' => (int) ($payload['template_id'] ?? 0)), $meta);
        return $template;
    }

    private function fetchTemplateSectionRows($brandId, int $templateId): array
    {
        $table = $this->tables['template_sections'];
        if (!$this->hasTable($table)) { return array(); }
        $rows = $this->fetchAll("SELECT * FROM {$table} WHERE brand_id = ? AND template_id = ? AND status = 'active' ORDER BY sort_order ASC, id ASC", array($brandId, $templateId));
        $out = array();
        foreach ($rows as $row) { $out[] = $this->formatTemplateSectionRow($row); }
        return $out;
    }

    private function formatTemplateSectionRow(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'section_key' => (string) ($row['section_key'] ?? ''),
            'section_name' => (string) ($row['section_name'] ?? 'General'),
            'section_type' => (string) ($row['section_type'] ?? 'general'),
            'section_type_label' => $this->labelText($row['section_type'] ?? 'general'),
            'audience' => $this->templateQuestionAudience($row['audience'] ?? 'all'),
            'weight_pct' => round((float) ($row['weight_pct'] ?? 0), 2),
            'scoring_mode' => (string) ($row['scoring_mode'] ?? 'rating'),
            'is_required' => (int) ($row['is_required'] ?? 1),
            'sort_order' => (int) ($row['sort_order'] ?? 0),
            'description' => (string) ($row['description'] ?? ''),
            'question_count' => 0,
            'total_weight' => 0.0,
            'questions' => array(),
        );
    }

    private function mergeEnterpriseTemplateSections(array $enterpriseSections, array $questionSections): array
    {
        $merged = array();
        foreach ($enterpriseSections as $section) {
            $key = trim((string) ($section['section_name'] ?? 'General'));
            if ($key === '') { $key = 'General'; }
            $merged[$key] = $section;
        }
        foreach ($questionSections as $name => $section) {
            $key = trim((string) $name);
            if ($key === '') { $key = 'General'; }
            if (!isset($merged[$key])) {
                $merged[$key] = array(
                    'id' => 0,
                    'section_key' => strtolower(preg_replace('/[^a-z0-9]+/i', '_', $key)),
                    'section_name' => $key,
                    'section_type' => $this->cleanString($section['questions'][0]['section_type'] ?? 'general', 80),
                    'section_type_label' => $this->labelText($section['questions'][0]['section_type'] ?? 'general'),
                    'audience' => 'all',
                    'weight_pct' => round((float) ($section['total_weight'] ?? 0), 2),
                    'scoring_mode' => 'rating',
                    'is_required' => 1,
                    'sort_order' => 999,
                    'description' => '',
                    'question_count' => 0,
                    'total_weight' => 0.0,
                    'questions' => array(),
                );
            }
            $merged[$key]['questions'] = array_values(array_merge($merged[$key]['questions'] ?? array(), $section['questions'] ?? array()));
            $merged[$key]['question_count'] = count($merged[$key]['questions']);
            $merged[$key]['total_weight'] = round((float) ($section['total_weight'] ?? 0), 2);
        }
        uasort($merged, function ($a, $b) {
            return ((int) ($a['sort_order'] ?? 0)) <=> ((int) ($b['sort_order'] ?? 0));
        });
        return $merged;
    }

    public function saveTemplateSection($brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId); $actorUserId = (int) $actorUserId;
        $table = $this->tables['template_sections'];
        if (!$this->hasTable($table)) { throw new \RuntimeException('Template sections table is not installed. Run Form Templates v3 SQL first.'); }
        $templates = $this->tables['templates'];
        $templateId = (int) ($payload['template_id'] ?? 0);
        $this->assertTemplateEditable($brandId, $templateId);
        $template = $this->fetchOne("SELECT id FROM {$templates} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $templateId));
        if (empty($template['id'])) { throw new \RuntimeException('Select a valid template before saving sections.'); }
        $sectionId = (int) ($payload['section_id'] ?? ($payload['id'] ?? 0));
        $sectionName = $this->cleanString($payload['section_name'] ?? '', 150);
        if ($sectionName === '') { throw new \RuntimeException('Section name is required.'); }
        $sectionKey = $this->cleanString($payload['section_key'] ?? '', 80);
        if ($sectionKey === '') { $sectionKey = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', $sectionName), '_')); }
        $old = null;
        if ($sectionId > 0) {
            $old = $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND template_id = ? AND id = ? LIMIT 1", array($brandId, $templateId, $sectionId));
            if (empty($old)) { throw new \RuntimeException('Template section not found.'); }
        }
        $now = date('Y-m-d H:i:s');
        $data = array(
            'brand_id' => $brandId,
            'template_id' => $templateId,
            'section_key' => $sectionKey,
            'section_name' => $sectionName,
            'section_type' => $this->cleanString($payload['section_type'] ?? 'general', 80),
            'audience' => $this->templateQuestionAudience($payload['audience'] ?? 'all'),
            'weight_pct' => $this->decimalBetween($payload['weight_pct'] ?? 0, 0, 100),
            'scoring_mode' => $this->cleanString($payload['scoring_mode'] ?? 'rating', 80),
            'is_required' => $this->truthyInt($payload['is_required'] ?? 1),
            'sort_order' => $this->intBetween($payload['sort_order'] ?? 0, 0, 9999),
            'description' => $this->cleanString($payload['description'] ?? '', 500),
            'status' => 'active',
            'updated_at' => $now,
        );
        if ($sectionId > 0) {
            $this->dbUpdateRow($table, $data, array('brand_id' => $brandId, 'template_id' => $templateId, 'id' => $sectionId));
        } else {
            $data['created_at'] = $now;
            $sectionId = (int) $this->dbInsertRow($table, $data);
        }
        $detail = $this->getTemplateDetail($brandId, $templateId);
        $this->writeAppraisalAudit($brandId, $actorUserId, 'appraisal_template_section.saved', $old, array('section_id' => $sectionId, 'template' => $detail), $meta);
        return $detail ?: array();
    }

    private function fetchKraLibraryRows($brandId, array $filters = array()): array
    {
        $table = $this->tables['kra_library'];
        if (!$this->hasTable($table)) { return array(); }
        $q = $this->cleanString($filters['q'] ?? '', 120);
        $where = array('brand_id = ?', "status = 'active'");
        $params = array($brandId);
        if ($q !== '') {
            $where[] = '(kra_name LIKE ? OR kra_key LIKE ? OR target_label LIKE ?)';
            $like = '%' . $q . '%'; $params[] = $like; $params[] = $like; $params[] = $like;
        }
        $rows = $this->fetchAll("SELECT * FROM {$table} WHERE " . implode(' AND ', $where) . " ORDER BY section_type ASC, sort_order ASC, id ASC LIMIT 80", $params);
        $out = array();
        foreach ($rows as $row) { $out[] = $this->formatKraLibraryRow($row); }
        return $out;
    }

    private function formatKraLibraryRow(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'kra_key' => (string) ($row['kra_key'] ?? ''),
            'kra_name' => (string) ($row['kra_name'] ?? ''),
            'section_type' => (string) ($row['section_type'] ?? 'kra_goals'),
            'target_label' => (string) ($row['target_label'] ?? ''),
            'measurement_unit' => (string) ($row['measurement_unit'] ?? ''),
            'default_target_value' => (string) ($row['default_target_value'] ?? ''),
            'default_weight_pct' => round((float) ($row['default_weight_pct'] ?? 0), 2),
            'audience' => $this->templateQuestionAudience($row['audience'] ?? 'employee'),
            'evidence_required' => (int) ($row['evidence_required'] ?? 0),
            'applicability' => array(
                'department_ids' => $this->decodeJsonArray($row['department_ids_json'] ?? ''),
                'designation_ids' => $this->decodeJsonArray($row['designation_ids_json'] ?? ''),
                'employee_types' => $this->decodeJsonArray($row['employee_types_json'] ?? ''),
            ),
            'status' => (string) ($row['status'] ?? 'active'),
        );
    }

    public function saveKraLibraryItem($brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        $table = $this->tables['kra_library'];
        if (!$this->hasTable($table)) { throw new \RuntimeException('KRA library table is not installed. Run Form Templates v3 SQL first.'); }
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId); $actorUserId = (int) $actorUserId;
        $id = (int) ($payload['kra_id'] ?? ($payload['id'] ?? 0));
        $name = $this->cleanString($payload['kra_name'] ?? '', 180);
        if ($name === '') { throw new \RuntimeException('KRA / goal name is required.'); }
        $old = null;
        if ($id > 0) {
            $old = $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $id));
            if (empty($old)) { throw new \RuntimeException('KRA library row not found.'); }
        }
        $kraKey = $this->cleanString($payload['kra_key'] ?? '', 100);
        if ($kraKey === '') { $kraKey = $this->generateKraKey($brandId); }
        $applicability = is_array($payload['applicability'] ?? null) ? $payload['applicability'] : array();
        $now = date('Y-m-d H:i:s');
        $data = array(
            'brand_id' => $brandId,
            'kra_key' => $kraKey,
            'kra_name' => $name,
            'section_type' => $this->cleanString($payload['section_type'] ?? 'kra_goals', 80),
            'target_label' => $this->cleanString($payload['target_label'] ?? '', 180),
            'measurement_unit' => $this->cleanString($payload['measurement_unit'] ?? '', 80),
            'default_target_value' => $this->cleanString($payload['default_target_value'] ?? '', 120),
            'default_weight_pct' => $this->decimalBetween($payload['default_weight_pct'] ?? ($payload['weight_pct'] ?? 0), 0, 100),
            'audience' => $this->templateQuestionAudience($payload['audience'] ?? 'employee'),
            'department_ids_json' => $this->encodeJson($this->positiveIntList($applicability['department_ids'] ?? array())),
            'designation_ids_json' => $this->encodeJson($this->positiveIntList($applicability['designation_ids'] ?? array())),
            'employee_types_json' => $this->encodeJson($this->cleanStringList($applicability['employee_types'] ?? array(), 60)),
            'evidence_required' => $this->truthyInt($payload['evidence_required'] ?? 1),
            'status' => 'active',
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $now,
        );
        if ($id > 0) { $this->dbUpdateRow($table, $data, array('brand_id' => $brandId, 'id' => $id)); }
        else { $data['created_by_user_id'] = $actorUserId > 0 ? $actorUserId : null; $data['created_at'] = $now; $id = (int) $this->dbInsertRow($table, $data); }
        $saved = $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $id));
        $formatted = $this->formatKraLibraryRow($saved ?: array());
        $this->writeAppraisalAudit($brandId, $actorUserId, 'appraisal_kra_library.saved', $old, $formatted, $meta);
        return $formatted;
    }

    public function addKraToTemplate($brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $kraId = (int) ($payload['kra_id'] ?? 0);
        $table = $this->tables['kra_library'];
        if (!$this->hasTable($table)) { throw new \RuntimeException('KRA library table is not installed.'); }
        $row = $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1", array($brandId, $kraId));
        if (empty($row)) { throw new \RuntimeException('KRA item not found.'); }
        $kra = $this->formatKraLibraryRow($row);
        return $this->saveTemplateQuestion($brandId, $actorUserId, array(
            'template_id' => (int) ($payload['template_id'] ?? 0),
            'question_text' => $kra['kra_name'],
            'question_type' => 'kra',
            'section_name' => $this->cleanString($payload['section_name'] ?? 'KRA / Goals', 150),
            'section_type' => $kra['section_type'],
            'audience' => $kra['audience'],
            'is_required' => 1,
            'weight_pct' => $this->decimalBetween($payload['weight_pct'] ?? $kra['default_weight_pct'], 0, 100),
            'sort_order' => $this->intBetween($payload['sort_order'] ?? 0, 0, 9999),
            'evidence_required' => $kra['evidence_required'],
            'target_label' => $kra['target_label'],
            'measurement_unit' => $kra['measurement_unit'],
            'target_value' => $kra['default_target_value'],
            'help_text' => 'Enter target vs actual achievement and provide evidence where available.',
            'question_bank_category' => 'KRA / Goals',
            'applicability' => $kra['applicability'],
        ), $meta);
    }

    private function generateQuestionBankKey($brandId): string
    {
        return 'APP-BANK-' . date('ymd') . '-' . strtoupper(substr(sha1($brandId . microtime(true) . mt_rand()), 0, 8));
    }

    private function generateKraKey($brandId): string
    {
        return 'APP-KRA-' . date('ymd') . '-' . strtoupper(substr(sha1('kra' . $brandId . microtime(true) . mt_rand()), 0, 8));
    }

    private function viewerCanManageTemplates(array $context): bool
    {
        $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
        return in_array('*', $permissions, true)
            || in_array('appraisals.templates.manage', $permissions, true)
            || in_array('appraisals.manage', $permissions, true);
    }
}
