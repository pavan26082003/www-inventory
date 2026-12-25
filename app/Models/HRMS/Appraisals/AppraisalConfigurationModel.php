<?php

namespace App\Models\HRMS\Appraisals;

use Throwable;

/**
 * Appraisal configuration domain model.
 *
 * Phase 2B-1 physically owns workflow settings, rating-scale versions and
 * weight-profile versions. It temporarily extends AppraisalBaseModel only for
 * shared protected DB/audit primitives while the remaining domains are split.
 *
 * PHP 7.4 compatible.
 */
class AppraisalConfigurationModel extends AppraisalBaseModel
{


    public function getAppraisalConfigurationCatalog($brandId): array
    {
        $settings = $this->getWorkflowSettings($brandId);
        $scales = array();
        $profiles = array();
        if ($this->hasTable($this->tables['rating_scales'])) {
            $rows = $this->fetchAll("SELECT * FROM {$this->tables['rating_scales']} WHERE brand_id = ? AND status <> 'archived' ORDER BY is_locked ASC, version_no DESC, scale_name ASC", array($brandId));
            foreach ($rows as $row) {
                $row['id'] = (int) ($row['id'] ?? 0);
                $row['version_no'] = (int) ($row['version_no'] ?? 1);
                $row['is_locked'] = (!empty($row['is_locked']) || $this->versionedConfigurationUsedByPublishedCycle($brandId, $row['id'], true)) ? 1 : 0;
                $row['configuration'] = $this->decodeJsonArray($row['configuration_json'] ?? '');
                $scales[] = $row;
            }
        }
        if ($this->hasTable($this->tables['weight_profiles'])) {
            $rows = $this->fetchAll("SELECT * FROM {$this->tables['weight_profiles']} WHERE brand_id = ? AND status <> 'archived' ORDER BY is_locked ASC, version_no DESC, profile_name ASC", array($brandId));
            foreach ($rows as $row) {
                $row['id'] = (int) ($row['id'] ?? 0);
                $row['version_no'] = (int) ($row['version_no'] ?? 1);
                $row['is_locked'] = (!empty($row['is_locked']) || $this->versionedConfigurationUsedByPublishedCycle($brandId, $row['id'], false)) ? 1 : 0;
                $row['configuration'] = $this->decodeJsonArray($row['configuration_json'] ?? '');
                $profiles[] = $row;
            }
        }
        if (empty($scales)) { $scales[] = array('id'=>0,'scale_code'=>'LEGACY','scale_name'=>'Current workflow rating scale','version_no'=>1,'is_locked'=>0,'status'=>'active','configuration'=>$settings['rating_scale'] ?? array()); }
        if (empty($profiles)) { $profiles[] = array('id'=>0,'profile_code'=>'LEGACY','profile_name'=>'Current workflow weight profile','version_no'=>1,'is_locked'=>0,'status'=>'active','configuration'=>$settings['weightage'] ?? array()); }
        return array('rating_scales'=>$scales,'weight_profiles'=>$profiles);
    }



    public function saveRatingScale($brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->saveVersionedConfiguration($brandId, $actorUserId, $payload, 'rating_scale', $meta);
    }


    public function cloneRatingScale($brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        $payload['clone'] = 1; return $this->saveVersionedConfiguration($brandId, $actorUserId, $payload, 'rating_scale', $meta);
    }


    public function saveWeightProfile($brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->saveVersionedConfiguration($brandId, $actorUserId, $payload, 'weight_profile', $meta);
    }


    public function cloneWeightProfile($brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        $payload['clone'] = 1; return $this->saveVersionedConfiguration($brandId, $actorUserId, $payload, 'weight_profile', $meta);
    }



    private function saveVersionedConfiguration($brandId, int $actorUserId, array $payload, string $type, array $meta): array
    {
        $isScale = $type === 'rating_scale';
        $table = $isScale ? $this->tables['rating_scales'] : $this->tables['weight_profiles'];
        if (!$this->hasTable($table)) { throw new \RuntimeException('Versioned appraisal configuration tables are missing. Apply database/hrms_appraisal_backend_hardening.sql (and related additive migrations listed in docs/appraisals/APPRAISALS_SCHEMA_INVENTORY.md) before managing rating scales or weight profiles.'); }
        $idKey = $isScale ? 'rating_scale_id' : 'weight_profile_id';
        $id = (int) ($payload['id'] ?? ($payload[$idKey] ?? 0));
        $clone = !empty($payload['clone']);
        $old = $id > 0 ? $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $id)) : array();
        if ($id > 0 && empty($old)) { throw new \RuntimeException('Configuration version was not found.'); }
        if ($id > 0 && !$clone && (!empty($old['is_locked']) || $this->versionedConfigurationUsedByPublishedCycle($brandId, $id, $isScale))) { throw new \RuntimeException('This configuration version is locked. Clone it to make changes.'); }
        $now = date('Y-m-d H:i:s');
        $nameKey = $isScale ? 'scale_name' : 'profile_name';
        $codeKey = $isScale ? 'scale_code' : 'profile_code';
        $name = $this->cleanString($payload[$nameKey] ?? ($old[$nameKey] ?? ($isScale ? 'Rating Scale' : 'Weight Profile')), 160);
        $code = $this->cleanString($payload[$codeKey] ?? ($old[$codeKey] ?? ''), 80);
        if ($clone || ($id <= 0 && $code === '')) { $code = strtoupper(($isScale ? 'RS' : 'WP') . '-' . date('ymd') . '-' . substr(sha1(microtime(true) . mt_rand()), 0, 8)); }
        $status = $this->cleanSettingKey($payload['status'] ?? ($old['status'] ?? 'draft'), 20);
        if (!in_array($status, array('draft','active','inactive','archived'), true)) { $status = 'draft'; }
        $configuration = is_array($payload['configuration'] ?? null) ? $payload['configuration'] : $this->decodeJsonArray($old['configuration_json'] ?? '');
        if (empty($configuration)) { $configuration = $isScale ? ($this->getWorkflowSettings($brandId)['rating_scale'] ?? array()) : ($this->getWorkflowSettings($brandId)['weightage'] ?? array()); }
        if ($isScale) { $this->validateVersionedRatingScaleConfiguration($configuration); }
        else { $this->validateVersionedWeightProfileConfiguration($configuration); }
        $data = array($codeKey=>$code,$nameKey=>$name,'configuration_json'=>$this->encodeJson($configuration),'status'=>$status,'updated_at'=>$now);
        if ($clone || $id <= 0) {
            $data['brand_id']=$brandId; $data['version_no']=max(1,(int) ($old['version_no'] ?? 0)+1); $data['created_by_user_id']=$actorUserId > 0 ? $actorUserId : null; $data['created_at']=$now; $data['is_locked']=0;
            $cloneField = $isScale ? 'cloned_from_scale_id' : 'cloned_from_profile_id'; if ($clone && $id > 0) { $data[$cloneField]=$id; }
            $id=$this->dbInsertRow($table,$data);
        } else { $this->dbUpdateRow($table,$data,array('brand_id'=>$brandId,'id'=>$id)); }
        $saved=$this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1",array($brandId,$id)); $saved['configuration']=$this->decodeJsonArray($saved['configuration_json'] ?? '');
        $this->writeAppraisalAudit($brandId,$actorUserId,'appraisal_' . $type . ($clone ? '.cloned' : '.saved'),$old,$saved,$meta);
        return $saved;
    }



    private function versionedConfigurationUsedByPublishedCycle($brandId, int $id, bool $isScale): bool
    {
        if ($id <= 0 || !$this->hasTable($this->tables['cycles'])) { return false; }
        $column = $isScale ? 'rating_scale_id' : 'weight_profile_id';
        if (!$this->hasAppraisalColumn($this->tables['cycles'], $column)) { return false; }
        $row = $this->fetchOne("SELECT id FROM {$this->tables['cycles']} WHERE brand_id = ? AND {$column} = ? AND (published_at IS NOT NULL OR status NOT IN ('draft','cancelled')) LIMIT 1", array($brandId,$id));
        return !empty($row['id']);
    }


    private function validateVersionedWeightProfileConfiguration(array $configuration): void
    {
        $weights = $this->extractVersionedWeights($configuration);
        if (empty($weights)) {
            throw new \RuntimeException('Weight profile must contain numeric scoring weights.');
        }
        $total = array_sum($weights);
        if (abs($total - 100.0) > 0.01) {
            throw new \RuntimeException('Weight profile must total exactly 100%. Current total is ' . number_format($total, 2) . '%.');
        }
    }


    private function validateVersionedRatingScaleConfiguration(array $configuration): void
    {
        $min = isset($configuration['min']) && is_numeric($configuration['min']) ? (float) $configuration['min'] : 1.0;
        $max = isset($configuration['max']) && is_numeric($configuration['max']) ? (float) $configuration['max'] : 5.0;
        if ($max <= $min) {
            throw new \RuntimeException('Rating scale maximum must be greater than its minimum.');
        }
        $labels = is_array($configuration['labels'] ?? null) ? $configuration['labels'] : array();
        $anchors = is_array($configuration['anchors'] ?? null) ? $configuration['anchors'] : array();
        if (empty($labels) && empty($anchors)) {
            throw new \RuntimeException('Rating scale must contain labels or rating anchors.');
        }
    }

    public function getSettingsPageData($brandId, array $viewerContext = []): array
    {
        $settings = $this->getWorkflowSettings($brandId);
        $canManage = $this->viewerCanManageSettings($viewerContext);

        return array(
            'schema_ready' => (bool) ($settings['schema_ready'] ?? false),
            'settings' => $settings,
            'can_manage' => $canManage,
            'cards' => $this->settingsSummaryCards($settings),
        );
    }


    public function getWorkflowSettings($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $defaults = $this->defaultWorkflowSettings();
        $defaults['brand_id'] = $brandId;

        $table = $this->tables['workflow_settings'];
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->hasTable($table)) {
            $defaults['schema_ready'] = false;
            $defaults['missing_table'] = $table;
            return $defaults;
        }

        try {
            $row = $this->fetchOne(
                "SELECT * FROM {$table} WHERE brand_id = ? ORDER BY id DESC LIMIT 1",
                array($brandId)
            );
        } catch (Throwable $e) {
            $defaults['schema_ready'] = false;
            $defaults['error'] = $e->getMessage();
            return $defaults;
        }

        if (empty($row)) {
            $defaults['schema_ready'] = true;
            $defaults['exists'] = false;
            return $defaults;
        }

        $settings = $defaults;
        $settings['schema_ready'] = true;
        $settings['exists'] = true;
        $settings['id'] = (int) ($row['id'] ?? 0);
        $settings['updated_at'] = (string) ($row['updated_at'] ?? ($row['created_at'] ?? ''));
        $settings['status'] = (string) ($row['status'] ?? 'active');

        $settings['rating_scale'] = $this->mergeRecursiveSettings(
            $defaults['rating_scale'],
            $this->decodeJsonArray($row['rating_scale_json'] ?? '')
        );
        $settings['weightage'] = $this->mergeRecursiveSettings(
            $defaults['weightage'],
            $this->decodeJsonArray($row['weightage_json'] ?? '')
        );
        $settings['grade_mapping'] = $this->normalizeGradeRows(
            $this->decodeJsonArray($row['grade_mapping_json'] ?? ''),
            $defaults['grade_mapping']
        );
        $settings['visibility_rules'] = $this->mergeRecursiveSettings(
            $defaults['visibility_rules'],
            $this->decodeJsonArray($row['visibility_rules_json'] ?? '')
        );
        $settings['reminder_rules'] = $this->mergeRecursiveSettings(
            $defaults['reminder_rules'],
            $this->decodeJsonArray($row['reminder_rules_json'] ?? '')
        );

        $settings['weightage']['total'] = $this->weightTotal($settings['weightage']);

        return $settings;
    }


    public function saveWorkflowSettings($brandId, int $actorUserId, array $payload, array $meta = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $actorUserId = (int) $actorUserId;
        $table = $this->tables['workflow_settings'];

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            throw new \RuntimeException('Invalid HRMS brand context.');
        }
        if (!$this->hasTable($table)) {
            throw new \RuntimeException('Appraisal settings table is not installed. Run the appraisal workflow schema SQL first.');
        }

        $settings = $this->sanitizeWorkflowSettings($payload);
        $weightTotal = $this->weightTotal($settings['weightage']);
        if (abs($weightTotal - 100.0) > 0.01) {
            throw new \RuntimeException('Appraisal weightage must total 100%. Current total is ' . number_format($weightTotal, 2) . '%.');
        }

        $existing = $this->fetchOne(
            "SELECT * FROM {$table} WHERE brand_id = ? ORDER BY id DESC LIMIT 1",
            array($brandId)
        );

        $now = date('Y-m-d H:i:s');
        $data = array(
            'brand_id' => $brandId,
            'rating_scale_json' => $this->encodeJson($settings['rating_scale']),
            'weightage_json' => $this->encodeJson($settings['weightage']),
            'grade_mapping_json' => $this->encodeJson($settings['grade_mapping']),
            'visibility_rules_json' => $this->encodeJson($settings['visibility_rules']),
            'reminder_rules_json' => $this->encodeJson($settings['reminder_rules']),
            'status' => 'active',
            'updated_at' => $now,
        );

        if (!empty($existing['id'])) {
            $this->dbUpdateRow($table, $data, array('id' => (int) $existing['id'], 'brand_id' => $brandId));
        } else {
            $data['created_at'] = $now;
            $this->dbInsertRow($table, $data);
        }

        $this->writeAppraisalAudit(
            $brandId,
            $actorUserId,
            'appraisal_settings.saved',
            $existing,
            $settings,
            $meta
        );

        return $this->getWorkflowSettings($brandId);
    }



    private function sanitizeWorkflowSettings(array $payload): array
    {
        $defaults = $this->defaultWorkflowSettings();

        $scaleType = (string) ($payload['rating_scale']['type'] ?? ($payload['rating_scale_type'] ?? 'rating_5'));
        $scaleType = in_array($scaleType, array('rating_5', 'rating_10'), true) ? $scaleType : 'rating_5';
        $max = $scaleType === 'rating_10' ? 10 : 5;
        $labels = array();
        $inputLabels = $payload['rating_scale']['labels'] ?? ($payload['rating_labels'] ?? array());
        if (!is_array($inputLabels)) {
            $inputLabels = array();
        }
        for ($i = 1; $i <= $max; $i++) {
            $labels[(string) $i] = $this->cleanString($inputLabels[(string) $i] ?? ($inputLabels[$i] ?? ($defaults['rating_scale']['labels'][(string) min($i, 5)] ?? ('Rating ' . $i))), 80);
        }
        $anchors = $this->sanitizeRatingAnchors($payload['rating_scale']['anchors'] ?? array(), $labels, $max);

        $rawWeight = $payload['weightage'] ?? array();
        if (!is_array($rawWeight)) {
            $rawWeight = array();
        }
        $weightage = array(
            'self_review' => $this->decimalBetween($rawWeight['self_review'] ?? 15, 0, 100),
            'manager_review' => $this->decimalBetween($rawWeight['manager_review'] ?? 40, 0, 100),
            'kra_target' => $this->decimalBetween($rawWeight['kra_target'] ?? 25, 0, 100),
            'attendance' => $this->decimalBetween($rawWeight['attendance'] ?? 10, 0, 100),
            'behavior' => $this->decimalBetween($rawWeight['behavior'] ?? 5, 0, 100),
            'hr_calibration' => $this->decimalBetween($rawWeight['hr_calibration'] ?? 5, 0, 100),
        );
        $weightage['total'] = $this->weightTotal($weightage);
        $weightage['default_profile_key'] = $this->cleanSettingKey($rawWeight['default_profile_key'] ?? 'general_staff', 80);
        $weightage['section_types'] = $this->sanitizeSectionTypes($rawWeight['section_types'] ?? array(), $defaults['weightage']['section_types']);
        $weightage['profiles'] = $this->sanitizeWeightProfiles($rawWeight['profiles'] ?? array(), $defaults['weightage']['profiles']);

        $profileKeys = array();
        foreach ($weightage['profiles'] as $profile) {
            if (!empty($profile['profile_key'])) {
                $profileKeys[] = (string) $profile['profile_key'];
            }
        }
        if (!in_array($weightage['default_profile_key'], $profileKeys, true) && !empty($profileKeys)) {
            $weightage['default_profile_key'] = $profileKeys[0];
        }

        $gradeRows = $this->normalizeGradeRows($payload['grade_mapping'] ?? array(), $defaults['grade_mapping']);

        $visibility = $payload['visibility_rules'] ?? array();
        if (!is_array($visibility)) {
            $visibility = array();
        }
        $visibilityRules = array(
            'employee_can_view_after_publish' => $this->truthyInt($visibility['employee_can_view_after_publish'] ?? 1),
            'manager_can_view_team_results' => $this->truthyInt($visibility['manager_can_view_team_results'] ?? 1),
            'show_score_breakdown' => $this->truthyInt($visibility['show_score_breakdown'] ?? 1),
            'allow_employee_download' => $this->truthyInt($visibility['allow_employee_download'] ?? 1),
            'pip_threshold' => $this->decimalBetween($visibility['pip_threshold'] ?? 50, 0, 100),
            'promotion_threshold' => $this->decimalBetween($visibility['promotion_threshold'] ?? 85, 0, 100),
            'lock_after_publish' => $this->truthyInt($visibility['lock_after_publish'] ?? 1),
            'appraisable_rules' => $this->sanitizeAppraisableRules($visibility['appraisable_rules'] ?? array(), $defaults['visibility_rules']['appraisable_rules']),
            'attendance_rules' => $this->sanitizeAttendanceRules($visibility['attendance_rules'] ?? array(), $defaults['visibility_rules']['attendance_rules']),
            'reviewer_rules' => $this->sanitizeReviewerRules($visibility['reviewer_rules'] ?? array(), $defaults['visibility_rules']['reviewer_rules']),
            'final_score_rules' => $this->sanitizeFinalScoreRules($visibility['final_score_rules'] ?? array(), $defaults['visibility_rules']['final_score_rules']),
        );

        if ($visibilityRules['promotion_threshold'] < $visibilityRules['pip_threshold']) {
            throw new \RuntimeException('Promotion threshold must be greater than or equal to PIP threshold.');
        }

        $reminders = $payload['reminder_rules'] ?? array();
        if (!is_array($reminders)) {
            $reminders = array();
        }
        $reminderRules = array(
            'self_review_due_days' => $this->intBetween($reminders['self_review_due_days'] ?? 7, 1, 90),
            'manager_review_due_days' => $this->intBetween($reminders['manager_review_due_days'] ?? 7, 1, 90),
            'first_reminder_days_before_due' => $this->intBetween($reminders['first_reminder_days_before_due'] ?? 3, 0, 30),
            'overdue_escalation_days' => $this->intBetween($reminders['overdue_escalation_days'] ?? 2, 0, 30),
            'hard_deadline' => $this->truthyInt($reminders['hard_deadline'] ?? 0),
            'soft_deadline' => $this->truthyInt(isset($reminders['soft_deadline']) ? $reminders['soft_deadline'] : 1),
            'grace_days' => $this->intBetween($reminders['grace_days'] ?? 3, 0, 60),
            'allow_hr_override' => $this->truthyInt(isset($reminders['allow_hr_override']) ? $reminders['allow_hr_override'] : 1),
            'reopen_requires_reason' => $this->truthyInt(isset($reminders['reopen_requires_reason']) ? $reminders['reopen_requires_reason'] : 1),
        );

        return array(
            'rating_scale' => array('type' => $scaleType, 'min' => 1, 'max' => $max, 'labels' => $labels, 'anchors' => $anchors),
            'weightage' => $weightage,
            'grade_mapping' => $gradeRows,
            'visibility_rules' => $visibilityRules,
            'reminder_rules' => $reminderRules,
        );
    }




    private function sanitizeRatingAnchors($rows, array $labels, int $max): array
    {
        if (!is_array($rows)) {
            $rows = array();
        }

        $byValue = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $value = $this->intBetween($row['value'] ?? 0, 1, $max);
            if ($value <= 0) {
                continue;
            }
            $byValue[$value] = array(
                'value' => $value,
                'label' => $this->cleanString($row['label'] ?? ($labels[(string) $value] ?? ('Rating ' . $value)), 80),
                'description' => $this->cleanString($row['description'] ?? '', 260),
                'score_pct' => $this->decimalBetween($row['score_pct'] ?? (($value / max(1, $max)) * 100), 0, 100),
            );
        }

        $out = array();
        for ($i = 1; $i <= $max; $i++) {
            if (isset($byValue[$i])) {
                $out[] = $byValue[$i];
                continue;
            }
            $out[] = array(
                'value' => $i,
                'label' => $this->cleanString($labels[(string) $i] ?? ('Rating ' . $i), 80),
                'description' => '',
                'score_pct' => round(($i / max(1, $max)) * 100, 2),
            );
        }

        return $out;
    }


    private function sanitizeSectionTypes($rows, array $fallback): array
    {
        if (!is_array($rows) || empty($rows)) {
            return $fallback;
        }

        $out = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $key = $this->cleanSettingKey($row['key'] ?? '', 80);
            $label = $this->cleanString($row['label'] ?? '', 120);
            if ($key === '' || $label === '') {
                continue;
            }
            $mode = $this->cleanSettingKey($row['scoring_mode'] ?? 'rating', 60);
            if (!in_array($mode, array('rating', 'target_vs_actual', 'system_score', 'rating_comment', 'calibration', 'text_only'), true)) {
                $mode = 'rating';
            }
            $out[] = array(
                'key' => $key,
                'label' => $label,
                'active' => $this->truthyInt($row['active'] ?? 1),
                'default_weight' => $this->decimalBetween($row['default_weight'] ?? 0, 0, 100),
                'scoring_mode' => $mode,
            );
        }

        return !empty($out) ? array_slice($out, 0, 24) : $fallback;
    }


    private function sanitizeWeightProfiles($rows, array $fallback): array
    {
        if (!is_array($rows) || empty($rows)) {
            return $fallback;
        }

        $out = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $key = $this->cleanSettingKey($row['profile_key'] ?? '', 80);
            $name = $this->cleanString($row['profile_name'] ?? '', 140);
            if ($key === '' || $name === '') {
                continue;
            }

            $applies = is_array($row['applies_to'] ?? null) ? $row['applies_to'] : array();
            $weights = is_array($row['weights'] ?? null) ? $row['weights'] : array();
            $cleanWeights = array();
            foreach ($weights as $weightKey => $value) {
                $weightKey = $this->cleanSettingKey($weightKey, 80);
                if ($weightKey === '') {
                    continue;
                }
                $cleanWeights[$weightKey] = $this->decimalBetween($value, 0, 100);
            }

            if (empty($cleanWeights)) {
                $cleanWeights = array('kra_target' => 35, 'manager_review' => 35, 'attendance' => 10, 'behavior' => 10, 'hr_calibration' => 10);
            }

            $out[] = array(
                'profile_key' => $key,
                'profile_name' => $name,
                'applies_to' => array(
                    'user_types' => $this->cleanAllowedStringList($applies['user_types'] ?? array(), array('brand_admin', 'employee', 'contractor'), 8),
                    'employment_types' => $this->cleanAllowedStringList($applies['employment_types'] ?? array(), array('full_time', 'part_time', 'contract', 'intern', 'consultant'), 8),
                    'employment_stages' => $this->cleanAllowedStringList($applies['employment_stages'] ?? array(), array('intern', 'trainee', 'probation', 'confirmed', 'contract_active'), 10),
                ),
                'weights' => $cleanWeights,
                'total' => round(array_sum(array_map('floatval', $cleanWeights)), 2),
            );
        }

        return !empty($out) ? array_slice($out, 0, 16) : $fallback;
    }


    private function sanitizeAppraisableRules($rules, array $fallback): array
    {
        if (!is_array($rules)) {
            $rules = array();
        }
        return array(
            'include_user_types' => $this->cleanAllowedStringList($rules['include_user_types'] ?? $fallback['include_user_types'], array('brand_admin', 'employee', 'contractor'), 8),
            'include_employment_types' => $this->cleanAllowedStringList($rules['include_employment_types'] ?? $fallback['include_employment_types'], array('full_time', 'part_time', 'contract', 'intern', 'consultant'), 8),
            'include_employment_stages' => $this->cleanAllowedStringList($rules['include_employment_stages'] ?? $fallback['include_employment_stages'], array('onboarding', 'intern', 'trainee', 'probation', 'confirmed', 'contract_active', 'notice_period'), 12),
            'exclude_statuses' => $this->cleanAllowedStringList($rules['exclude_statuses'] ?? $fallback['exclude_statuses'], array('inactive', 'blocked', 'resigned'), 6),
            'minimum_service_days' => $this->intBetween($rules['minimum_service_days'] ?? $fallback['minimum_service_days'], 0, 3650),
            'include_brand_admins' => $this->truthyInt($rules['include_brand_admins'] ?? $fallback['include_brand_admins']),
            'include_contractors' => $this->truthyInt($rules['include_contractors'] ?? $fallback['include_contractors']),
            'exclude_joined_after_cycle_start' => $this->truthyInt($rules['exclude_joined_after_cycle_start'] ?? $fallback['exclude_joined_after_cycle_start']),
            'require_login_enabled' => $this->truthyInt($rules['require_login_enabled'] ?? $fallback['require_login_enabled']),
        );
    }


    private function sanitizeAttendanceRules($rules, array $fallback): array
    {
        if (!is_array($rules)) {
            $rules = array();
        }
        $leavePenalty = $this->cleanSettingKey($rules['approved_leave_penalty'] ?? $fallback['approved_leave_penalty'], 20);
        if (!in_array($leavePenalty, array('none', 'low', 'medium', 'high'), true)) {
            $leavePenalty = 'low';
        }
        return array(
            'enabled' => $this->truthyInt($rules['enabled'] ?? $fallback['enabled']),
            'exclude_when_missing' => $this->truthyInt($rules['exclude_when_missing'] ?? ($fallback['exclude_when_missing'] ?? 1)),
            'approved_leave_penalty' => $leavePenalty,
            'late_penalty_pct' => $this->decimalBetween($rules['late_penalty_pct'] ?? $fallback['late_penalty_pct'], 0, 100),
            'absence_penalty_pct' => $this->decimalBetween($rules['absence_penalty_pct'] ?? $fallback['absence_penalty_pct'], 0, 100),
            'missed_punch_penalty_pct' => $this->decimalBetween($rules['missed_punch_penalty_pct'] ?? $fallback['missed_punch_penalty_pct'], 0, 100),
            'manual_correction_penalty_pct' => $this->decimalBetween($rules['manual_correction_penalty_pct'] ?? $fallback['manual_correction_penalty_pct'], 0, 100),
            'overtime_bonus_enabled' => $this->truthyInt($rules['overtime_bonus_enabled'] ?? $fallback['overtime_bonus_enabled']),
            'week_off_support_bonus_enabled' => $this->truthyInt($rules['week_off_support_bonus_enabled'] ?? $fallback['week_off_support_bonus_enabled']),
            'max_attendance_score' => $this->decimalBetween($rules['max_attendance_score'] ?? $fallback['max_attendance_score'], 0, 100),
        );
    }


    private function sanitizeReviewerRules($rules, array $fallback): array
    {
        if (!is_array($rules)) {
            $rules = array();
        }
        $primary = $this->cleanSettingKey($rules['primary_reviewer_rule'] ?? $fallback['primary_reviewer_rule'], 60);
        if (!in_array($primary, array('department_manager', 'designation_reports_to', 'manual_only'), true)) {
            $primary = 'department_manager';
        }
        $hrOwner = $this->cleanSettingKey($rules['hr_owner_rule'] ?? $fallback['hr_owner_rule'], 60);
        if (!in_array($hrOwner, array('cycle_creator', 'brand_admin', 'manual_only'), true)) {
            $hrOwner = 'cycle_creator';
        }
        return array(
            'primary_reviewer_rule' => $primary,
            'hr_owner_rule' => $hrOwner,
            'require_reviewer_before_publish' => $this->truthyInt($rules['require_reviewer_before_publish'] ?? $fallback['require_reviewer_before_publish']),
            'allow_manual_reviewer_override' => $this->truthyInt($rules['allow_manual_reviewer_override'] ?? $fallback['allow_manual_reviewer_override']),
            'allow_second_reviewer' => $this->truthyInt($rules['allow_second_reviewer'] ?? $fallback['allow_second_reviewer']),
            'block_self_review_by_manager' => $this->truthyInt($rules['block_self_review_by_manager'] ?? $fallback['block_self_review_by_manager']),
        );
    }


    private function sanitizeFinalScoreRules($rules, array $fallback): array
    {
        if (!is_array($rules)) {
            $rules = array();
        }
        $source = $this->cleanSettingKey($rules['final_score_source'] ?? $fallback['final_score_source'], 60);
        // Legacy values such as hr_final_rating are preserved in audit metadata only.
        // Authoritative scoring is always the configured weighted formula.
        if ($source !== 'weighted_formula') {
            $source = 'weighted_formula';
        }
        return array(
            'final_score_source' => $source,
            'legacy_final_score_source' => $this->cleanSettingKey($rules['legacy_final_score_source'] ?? ($rules['final_score_source'] ?? ''), 60),
            'require_hr_change_reason' => $this->truthyInt($rules['require_hr_change_reason'] ?? $fallback['require_hr_change_reason']),
            'max_hr_adjustment_pct' => $this->decimalBetween($rules['max_hr_adjustment_pct'] ?? $fallback['max_hr_adjustment_pct'], 0, 100),
            'publish_requires_finalized' => $this->truthyInt($rules['publish_requires_finalized'] ?? $fallback['publish_requires_finalized']),
            'employee_acknowledgement_required' => $this->truthyInt($rules['employee_acknowledgement_required'] ?? $fallback['employee_acknowledgement_required']),
            'allow_result_appeal' => $this->truthyInt($rules['allow_result_appeal'] ?? $fallback['allow_result_appeal']),
        );
    }


    private function cleanAllowedStringList($values, array $allowed, int $limit = 20): array
    {
        if (!is_array($values)) {
            $values = is_string($values) ? explode(',', $values) : array();
        }
        $out = array();
        foreach ($values as $value) {
            $value = $this->cleanSettingKey($value, 80);
            if ($value === '') {
                continue;
            }
            if (!empty($allowed) && !in_array($value, $allowed, true)) {
                continue;
            }
            $out[$value] = true;
        }
        return array_slice(array_keys($out), 0, $limit);
    }


    private function normalizeGradeRows($rows, array $fallback): array
    {
        if (!is_array($rows) || empty($rows)) {
            return $fallback;
        }

        $out = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $grade = strtoupper($this->cleanString($row['grade'] ?? '', 20));
            $label = $this->cleanString($row['label'] ?? $grade, 80);
            $min = $this->decimalBetween($row['min_score'] ?? 0, 0, 100);
            $max = $this->decimalBetween($row['max_score'] ?? 100, 0, 100);
            if ($grade === '') {
                continue;
            }
            if ($max < $min) {
                $temp = $min;
                $min = $max;
                $max = $temp;
            }
            $out[] = array(
                'grade' => $grade,
                'label' => $label !== '' ? $label : $grade,
                'min_score' => $min,
                'max_score' => $max,
            );
        }

        if (empty($out)) {
            return $fallback;
        }

        usort($out, function ($a, $b) {
            return ((float) ($b['min_score'] ?? 0)) <=> ((float) ($a['min_score'] ?? 0));
        });

        return array_slice($out, 0, 12);
    }


    private function settingsSummaryCards(array $settings): array
    {
        $weightTotal = $this->weightTotal($settings['weightage'] ?? array());
        $gradeCount = is_array($settings['grade_mapping'] ?? null) ? count($settings['grade_mapping']) : 0;
        $scaleMax = (int) ($settings['rating_scale']['max'] ?? 5);
        $visibility = !empty($settings['visibility_rules']['employee_can_view_after_publish']) ? 'After publish' : 'Hidden';
        $profiles = is_array($settings['weightage']['profiles'] ?? null) ? $settings['weightage']['profiles'] : array();
        $sections = is_array($settings['weightage']['section_types'] ?? null) ? $settings['weightage']['section_types'] : array();
        $reviewerRules = is_array($settings['visibility_rules']['reviewer_rules'] ?? null) ? $settings['visibility_rules']['reviewer_rules'] : array();
        $reviewerRequired = !empty($reviewerRules['require_reviewer_before_publish']) ? 'Required' : 'Optional';

        return array(
            array('label' => 'Rating Scale', 'value' => '1-' . $scaleMax, 'note' => $scaleMax === 10 ? '10-point rating' : '5-point rating'),
            array('label' => 'Default Weight', 'value' => number_format($weightTotal, 0) . '%', 'note' => abs($weightTotal - 100) <= 0.01 ? 'Balanced' : 'Needs correction'),
            array('label' => 'Weight Profiles', 'value' => (string) count($profiles), 'note' => 'Role/group scoring profiles'),
            array('label' => 'Section Types', 'value' => (string) count($sections), 'note' => 'Template building blocks'),
            array('label' => 'Grade Bands', 'value' => (string) $gradeCount, 'note' => 'Final result mapping'),
            array('label' => 'Reviewer Rule', 'value' => $reviewerRequired, 'note' => 'Before cycle publish'),
            array('label' => 'Employee Results', 'value' => $visibility, 'note' => 'Visibility policy'),
        );
    }



    private function viewerCanManageSettings(array $context): bool
    {
        $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
        return in_array('*', $permissions, true) || in_array('appraisals.settings.manage', $permissions, true);
    }


    private function weightTotal(array $weightage): float
    {
        $total = 0.0;
        foreach (array('self_review', 'manager_review', 'kra_target', 'attendance', 'behavior', 'hr_calibration') as $key) {
            $total += (float) ($weightage[$key] ?? 0);
        }
        return round($total, 2);
    }
}
