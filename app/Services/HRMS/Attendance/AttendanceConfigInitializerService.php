<?php

namespace App\Services\HRMS\Attendance;

use App\Models\HRMS\HRMSOrganizationModel;

/**
 * Idempotent brand-level creation of missing Attendance V2 system templates.
 */
class AttendanceConfigInitializerService extends HRMSOrganizationModel
{
    /** @var EmployeeAttendanceSetupService|null */
    private $setupService;

    /** Singleton company-wide policy families (only one active/draft non-archived per brand). Attendance policies are independent definitions and are not singletons. */
    private static $singletonFamilies = array(
        'weekly_off_policy',
        'leave_cl_policy',
        'overtime_policy',
    );

    /**
     * @return array<string,mixed>
     */
    public function status($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $inventory = $this->buildInventory($brandId);
        $items = array();
        foreach (AttendanceConfigTemplateCatalogue::all() as $template) {
            $templateId = (string) $template['template_id'];
            $state = $this->resolveTemplateState($template, $inventory);
            $items[$templateId] = array_merge($state, array(
                'template_id' => $templateId,
                'name' => (string) ($template['name'] ?? $templateId),
                'description' => (string) ($template['description'] ?? ''),
                'workspace' => (string) ($template['workspace'] ?? ''),
                'create_on_init' => !empty($template['create_on_init']),
                'status_on_create' => (string) ($template['status_on_create'] ?? 'draft'),
            ));
        }

        return array(
            'catalogue_version' => AttendanceConfigTemplateCatalogue::VERSION,
            'brand_id' => $brandId,
            'templates' => $items,
            'summary' => $this->summarizeStates($items),
        );
    }

    /**
     * @param array<string,mixed> $options
     * @return array<string,mixed>
     */
    public function initializeMissing($brandId, int $actorId, array $options = array()): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $result = array(
            'created' => array(),
            'skipped' => array(),
            'errors' => array(),
            'lock_acquired' => false,
        );
        if ($brandId === '') {
            $result['errors'][] = array('message' => 'Invalid brand.', 'template_id' => '');
            return $result;
        }

        if (!$this->tableExists('hrms_attendance_config_init') || !$this->tableExists('hrms_attendance_profile_presets')) {
            $result['errors'][] = array('message' => 'Required attendance defaults tables are missing. No defaults were created; verify the existing HRMS schema before retrying.', 'template_id' => '');
            return $result;
        }
        $lockName = 'hrms_att_cfg_init_' . sha1($brandId);
        $lockRow = $this->fetchOne('SELECT GET_LOCK(?, 10) AS locked', array($lockName));
        $result['lock_acquired'] = !empty($lockRow['locked']);
        if (!$result['lock_acquired']) {
            $result['errors'][] = array('message' => 'Another initialization is in progress for this company.', 'template_id' => '');
            return $result;
        }

        try {
            $filter = array();
            if (!empty($options['template_ids']) && is_array($options['template_ids'])) {
                foreach ($options['template_ids'] as $id) {
                    $filter[(string) $id] = true;
                }
            }
            $candidates = empty($filter)
                ? AttendanceConfigTemplateCatalogue::initCandidates()
                : array_values(array_filter(AttendanceConfigTemplateCatalogue::all(), static function (array $t) use ($filter) {
                    return !empty($t['create_on_init']) && isset($filter[(string) ($t['template_id'] ?? '')]);
                }));

            $inventory = $this->buildInventory($brandId);
            foreach ($candidates as $template) {
                $templateId = (string) $template['template_id'];
                $state = $this->resolveTemplateState($template, $inventory);
                if ($state['state'] !== 'missing') {
                    $result['skipped'][] = array('template_id' => $templateId, 'reason' => $state['state'], 'detail' => $state['reason'] ?? '');
                    continue;
                }
                if ($this->singletonFamilyBlocked($brandId, $template, $inventory)) {
                    $result['skipped'][] = array('template_id' => $templateId, 'reason' => 'family_exists', 'detail' => 'Company already has a policy in this family.');
                    continue;
                }
                try {
                    // Rule set + rule are atomic; shifts/presets use their own persistence.
                    $atomic = in_array($template['entity_type'], array('org_rule', 'approval_rule'), true);
                    if ($atomic) $this->db->begin_transaction();
                    $created = $this->createFromTemplate($brandId, $template, $actorId, $options);
                    if ($created) {
                        $this->writeInitLog($brandId, $templateId, 'created', $actorId, $created);
                        if ($atomic) $this->db->commit();
                        $result['created'][] = array('template_id' => $templateId, 'entity' => $created);
                        $inventory = $this->buildInventory($brandId);
                    } else {
                        if ($atomic) $this->db->rollback();
                        throw new \RuntimeException('Unable to create starter configuration.');
                    }
                } catch (\Throwable $e) {
                    if (!empty($atomic)) $this->db->rollback();
                    $result['errors'][] = array('template_id' => $templateId, 'message' => $e->getMessage());
                }
            }
            // Assignment is a separate transaction in the existing model.
            // Never replace an existing, historical, scheduled or disabled company assignment.
            if (empty($result['errors']) && (empty($filter) || isset($filter['shift.general']))) {
                $this->ensureDefaultShift($brandId, $actorId, $result);
            }
        } catch (\Throwable $e) {
            $this->db->rollback();
            $result['errors'][] = array('template_id' => '', 'message' => $e->getMessage());
        } finally {
            $this->fetchOne('SELECT RELEASE_LOCK(?) AS released', array($lockName));
        }

        return $result;
    }

    /**
     * @return array<string,mixed>
     */
    public function restoreTemplate($brandId, string $templateId, int $actorId): array
    {
        $template = AttendanceConfigTemplateCatalogue::byId($templateId);
        if ($template === null) {
            return array('success' => false, 'message' => 'Unknown template.', 'data' => array());
        }
        return array(
            'success' => true,
            'message' => 'Restore completed.',
            'data' => $this->initializeMissing($brandId, $actorId, array('template_ids' => array($templateId))),
        );
    }

    /**
     * @return array<string,mixed>
     */
    private function buildInventory($brandId): array
    {
        $shifts = $this->getShiftTemplates($brandId);
        $shiftByCode = array();
        foreach ($shifts as $shift) {
            $shiftByCode[strtoupper((string) ($shift['shift_code'] ?? ''))] = $shift;
        }

        // Recognize an existing company General Shift even when the legacy code differs.
        if (!isset($shiftByCode['GENERAL'])) {
            foreach ($shifts as $shift) {
                if (empty($shift['branch_id']) && strcasecmp(trim((string) $shift['shift_name']), 'General Shift') === 0) {
                    $shiftByCode['GENERAL'] = $shift;
                    break;
                }
            }
        }
        $presets = $this->fetchAll('SELECT * FROM hrms_attendance_profile_presets WHERE brand_id = ?', array($brandId));
        foreach ($presets as &$presetRow) $presetRow['config'] = $this->decodeJson($presetRow['config_json'] ?? '{}');
        unset($presetRow);
        $presetByCode = array();
        foreach ($presets as $preset) {
            $presetByCode[strtoupper((string) ($preset['preset_code'] ?? ''))] = $preset;
        }

        $ruleTypes = array(
            'attendance_policy', 'leave_cl_policy', 'overtime_policy', 'weekly_off_policy',
            'attendance_deduction_rule', 'attendance_bonus_rule', 'request_approval_policy', 'custom_leave_type',
        );
        $rules = $this->getRules($brandId, $ruleTypes);
        $rulesByCode = array();
        $rulesByTemplate = array();
        foreach ($rules as $rule) {
            $rulesByCode[strtoupper((string) ($rule['rule_code'] ?? ''))] = $rule;
            $config = is_array($rule['config'] ?? null) ? $rule['config'] : array();
            $tid = (string) ($config['_template_id'] ?? '');
            if ($tid !== '') {
                if (!isset($rulesByTemplate[$tid])) {
                    $rulesByTemplate[$tid] = array();
                }
                $rulesByTemplate[$tid][] = $rule;
            }
        }

        $companyFamilies = array();
        foreach (self::$singletonFamilies as $family) {
            $companyFamilies[$family] = $this->hasCompanyWidePolicyFamily($brandId, $family);
        }

        $hasCompanyShiftAssignment = false;
        foreach ($this->getShiftScopeAssignments($brandId) as $assignment) {
            if ((string) ($assignment['scope_type'] ?? '') === 'company') {
                $hasCompanyShiftAssignment = true;
                break;
            }
        }

        $hasHoliday = !empty($this->getCalendarEvents($brandId));
        $initialized = array();
        if ($this->tableExists('hrms_attendance_config_init')) {
            foreach ($this->fetchAll('SELECT template_id FROM hrms_attendance_config_init WHERE brand_id = ?', array($brandId)) as $entry) {
                $initialized[(string) $entry['template_id']] = true;
            }
        }

        return array(
            'shift_by_code' => $shiftByCode,
            'preset_by_code' => $presetByCode,
            'rules_by_code' => $rulesByCode,
            'rules_by_template' => $rulesByTemplate,
            'company_families' => $companyFamilies,
            'has_company_shift_assignment' => $hasCompanyShiftAssignment,
            'has_holiday_events' => $hasHoliday,
            'initialized' => $initialized,
        );
    }

    /**
     * @param array<string,mixed> $template
     * @param array<string,mixed> $inventory
     * @return array<string,mixed>
     */
    private function resolveTemplateState(array $template, array $inventory): array
    {
        $templateId = (string) $template['template_id'];
        $entity = (string) ($template['entity_type'] ?? '');
        $code = strtoupper((string) ($template['code'] ?? ''));

        if ($entity === 'calendar_hint') {
            if (!empty($inventory['has_holiday_events'])) {
                return array('state' => 'configured', 'reason' => 'calendar_events_exist');
            }
            return array('state' => 'missing', 'reason' => 'no_holiday_calendar');
        }

        if ($entity === 'shift' || $entity === 'preset') {
            $state = $entity === 'shift' ? $this->stateForShift($template, $inventory['shift_by_code'][$code] ?? null) : $this->stateForPreset($template, $inventory['preset_by_code'][$code] ?? null);
            if ($state['state'] === 'missing' && !empty($inventory['initialized'][$templateId])) return array('state' => 'customized', 'reason' => 'previously_initialized');
            return $state;
        }

        $matches = $inventory['rules_by_template'][$templateId] ?? array();
        if (empty($matches) && isset($inventory['rules_by_code'][$code])) {
            $matches = array($inventory['rules_by_code'][$code]);
        }
        $state = $this->stateForRules($template, $matches);
        if ($state['state'] === 'missing' && !empty($inventory['initialized'][$templateId])) return array('state' => 'customized', 'reason' => 'previously_initialized');
        // Company already owns a policy in this singleton family (attendance/leave/OT/weekly-off).
        // Do not present overlapping starters as "missing".
        $ruleType = (string) ($template['rule_type'] ?? '');
        if (($state['state'] ?? '') === 'missing'
            && $ruleType !== ''
            && $ruleType !== 'weekly_off_policy'
            && in_array($ruleType, self::$singletonFamilies, true)
            && !empty($inventory['company_families'][$ruleType])
        ) {
            return array(
                'state' => 'configured',
                'reason' => 'existing_company_policy',
                'record_id' => 0,
            );
        }
        return $state;
    }

    /**
     * @param array<string,mixed> $template
     * @param array<string,mixed>|null $row
     * @return array<string,mixed>
     */
    private function stateForShift(array $template, $row): array
    {
        if ($row === null || empty($row)) {
            return array('state' => 'missing', 'reason' => 'not_found');
        }
        $status = (string) ($row['status'] ?? '');
        if (in_array($status, array('inactive', 'archived'), true)) {
            return array('state' => 'inactive', 'reason' => 'intentionally_disabled', 'record_id' => (int) ($row['id'] ?? 0));
        }
        return array('state' => 'configured', 'reason' => 'shift_code', 'record_id' => (int) ($row['id'] ?? 0));
    }

    /**
     * @param array<string,mixed> $template
     * @param array<string,mixed>|null $row
     * @return array<string,mixed>
     */
    private function stateForPreset(array $template, $row): array
    {
        if ($row === null || empty($row)) {
            return array('state' => 'missing', 'reason' => 'not_found');
        }
        $status = (string) ($row['status'] ?? '');
        if (in_array($status, array('inactive', 'archived'), true)) {
            return array('state' => 'inactive', 'reason' => 'intentionally_disabled', 'record_id' => (int) ($row['id'] ?? 0));
        }
        $cfg = is_array($row['config'] ?? null) ? $row['config'] : array();
        if ($this->configDiffers($template['config'] ?? array(), $cfg, array('attendance_mode'))) {
            return array('state' => 'customized', 'reason' => 'config_diff', 'record_id' => (int) ($row['id'] ?? 0));
        }
        return array('state' => 'configured', 'reason' => 'preset_code', 'record_id' => (int) ($row['id'] ?? 0));
    }

    /**
     * @param array<string,mixed> $template
     * @param array<int,array<string,mixed>> $rows
     * @return array<string,mixed>
     */
    private function stateForRules(array $template, array $rows): array
    {
        if (empty($rows)) {
            return array('state' => 'missing', 'reason' => 'not_found');
        }
        usort($rows, static function (array $a, array $b) {
            $rank = array('active' => 3, 'draft' => 2, 'inactive' => 1, 'archived' => 0);
            $sa = $rank[(string) ($a['status'] ?? '')] ?? 0;
            $sb = $rank[(string) ($b['status'] ?? '')] ?? 0;
            return $sb <=> $sa;
        });
        $row = $rows[0];
        $status = (string) ($row['status'] ?? '');
        if (in_array($status, array('inactive', 'archived'), true)) {
            return array('state' => 'inactive', 'reason' => 'intentionally_disabled', 'record_id' => (int) ($row['id'] ?? 0));
        }
        if ($status === 'draft') {
            return array('state' => 'draft', 'reason' => 'draft_record', 'record_id' => (int) ($row['id'] ?? 0));
        }
        $cfg = is_array($row['config'] ?? null) ? $row['config'] : array();
        $metaSkip = array('_template_id', '_origin', 'source');
        if ($this->configDiffers($template['config'] ?? array(), $cfg, $metaSkip)) {
            return array('state' => 'customized', 'reason' => 'config_diff', 'record_id' => (int) ($row['id'] ?? 0));
        }
        if (empty($cfg['_template_id']) && trim((string) ($row['notes'] ?? '')) !== '' && stripos((string) $row['notes'], 'system_template') === false) {
            return array('state' => 'customized', 'reason' => 'custom_notes', 'record_id' => (int) ($row['id'] ?? 0));
        }
        return array('state' => 'configured', 'reason' => 'rule_match', 'record_id' => (int) ($row['id'] ?? 0));
    }

    /**
     * @param array<string,mixed> $template
     * @param array<string,mixed> $inventory
     */
    private function singletonFamilyBlocked($brandId, array $template, array $inventory): bool
    {
        $ruleType = (string) ($template['rule_type'] ?? '');
        if ($ruleType === '' || $ruleType === 'weekly_off_policy' || !in_array($ruleType, self::$singletonFamilies, true)) {
            return false;
        }
        if (!empty($inventory['company_families'][$ruleType])) {
            $state = $this->resolveTemplateState($template, $inventory);
            return ($state['state'] ?? '') === 'missing';
        }
        return false;
    }

    /** True when a company-wide attendance policy is active now or scheduled, or legacy thresholds exist. */
    private function hasCompanyAttendanceDefault($brandId): bool
    {
        if ($this->hasLegacyAttendanceSettings($brandId, 'attendance_policy')) {
            return true;
        }
        $row = $this->fetchOne(
            "SELECT r.id FROM " . $this->orgTable('rules') . " r
             INNER JOIN " . $this->orgTable('rule_sets') . " rs ON rs.id = r.rule_set_id
             WHERE r.brand_id = ? AND r.rule_type = 'attendance_policy' AND r.status = 'active'
               AND rs.scope_type = 'company' AND rs.status = 'active'
               AND (rs.effective_to IS NULL OR rs.effective_to >= CURDATE())
             LIMIT 1",
            array($brandId)
        );
        return !empty($row);
    }

    private function hasCompanyWidePolicyFamily($brandId, string $ruleType): bool
    {
        $rulesTable = $this->orgTable('rules');
        $setsTable = $this->orgTable('rule_sets');
        $row = $this->fetchOne(
            "SELECT r.id FROM {$rulesTable} r
             INNER JOIN {$setsTable} rs ON rs.id = r.rule_set_id
             WHERE r.brand_id = ? AND r.rule_type = ? AND rs.scope_type = 'company'
             LIMIT 1",
            array($brandId, $ruleType)
        );
        return !empty($row);
    }

    /**
     * @param array<string,mixed> $template
     * @param array<string,mixed> $options
     * @return array<string,mixed>
     */
    private function createFromTemplate($brandId, array $template, int $actorId, array $options): array
    {
        $entity = (string) ($template['entity_type'] ?? '');
        if ($entity === 'shift') {
            return $this->createShift($brandId, $template, $actorId, $options);
        }
        if ($entity === 'preset') {
            return $this->createPreset($brandId, $template, $actorId);
        }
        if ($entity === 'calendar_hint') {
            return array();
        }
        return $this->createOrgRule($brandId, $template, $actorId);
    }

    /**
     * @param array<string,mixed> $template
     * @param array<string,mixed> $options
     * @return array<string,mixed>
     */
    private function createShift($brandId, array $template, int $actorId, array $options): array
    {
        $cfg = $template['config'] ?? array();
        $shiftId = $this->saveShiftTemplate($brandId, array(
            'shift_name' => $cfg['shift_name'] ?? $template['name'],
            'shift_code' => $cfg['shift_code'] ?? $template['code'],
            'start_time' => $cfg['start_time'] ?? null,
            'end_time' => $cfg['end_time'] ?? null,
            'status' => $template['status_on_create'] ?? 'active',
        ), $actorId);
        if ($shiftId <= 0) {
            throw new \RuntimeException('Unable to create shift template.');
        }
        $out = array('type' => 'shift', 'id' => $shiftId);
        return $out;
    }

    private function ensureDefaultShift($brandId, int $actorId, array &$result): void
    {
        $inventory = $this->buildInventory($brandId);
        if (!empty($inventory['has_company_shift_assignment']) || !empty($inventory['initialized']['shift.company_default'])) return;
        $shift = $inventory['shift_by_code']['GENERAL'] ?? array();
        if (empty($shift) || ($shift['status'] ?? '') !== 'active' || !empty($shift['branch_id'])) return;
        // Existing legacy shift rules may express a different schedule; leave them for HR review.
        foreach ($this->getRules($brandId, array('shift_policy')) as $legacy) {
            if (($legacy['status'] ?? '') === 'active') {
                $result['skipped'][] = array('template_id' => 'shift.company_default', 'reason' => 'legacy_shift_review');
                return;
            }
        }
        $id = $this->saveShiftScopeAssignment($brandId, array(
            'shift_id' => (int) $shift['id'], 'scope_type' => 'company',
            'effective_from' => date('Y-m-d'), 'status' => 'active',
        ), $actorId);
        if ($id <= 0) throw new \RuntimeException('Unable to create the company default shift assignment.');
        $entity = array('type' => 'shift_assignment', 'id' => $id);
        $this->writeInitLog($brandId, 'shift.company_default', 'created', $actorId, $entity);
        $result['created'][] = array('template_id' => 'shift.company_default', 'entity' => $entity);
    }

    private function hasLegacyAttendanceSettings($brandId, string $type): bool
    {
        if (!in_array($type, array('attendance_policy', 'weekly_off_policy'), true)) return false;
        foreach ($this->getRules($brandId, array('company_policy', 'shift_policy')) as $legacy) {
            if (($legacy['status'] ?? '') !== 'active') continue;
            $cfg = $legacy['config'] ?? array();
            $keys = $type === 'attendance_policy'
                ? array('full_day_minimum_minutes','half_day_minimum_minutes','minimum_full_day_minutes','minimum_half_day_minutes','grace_minutes','auto_mark_absent')
                : array('primary_weekly_off','saturday_rule','weekly_offs','working_days','weekly_off_days');
            foreach ($keys as $key) if (array_key_exists($key, $cfg)) return true;
            if ($type === 'attendance_policy' && ($legacy['rule_type'] ?? '') === 'shift_policy') return true;
        }
        return false;
    }

    /**
     * @param array<string,mixed> $template
     * @return array<string,mixed>
     */
    private function createPreset($brandId, array $template, int $actorId): array
    {
        $cfg = is_array($template['config'] ?? null) ? $template['config'] : array();
        $mode = (string) ($cfg['attendance_mode'] ?? 'office');
        unset($cfg['attendance_mode']);
        $id = $this->setup()->savePreset($brandId, array(
            'preset_name' => $template['name'],
            'preset_code' => $template['code'],
            'attendance_mode' => $mode,
            'config' => $cfg,
            'status' => $template['status_on_create'] ?? 'active',
            'notes' => 'origin=system_template template_id=' . $template['template_id'],
        ), $actorId);
        if ($id <= 0) throw new \RuntimeException('Unable to create attendance preset.');
        return array('type' => 'preset', 'id' => $id);
    }

    /** Edit or explicitly activate an independent, company-owned weekly-off starter. */
    public function saveWeeklyDraft($brandId, array $data, int $actorId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $id = (int) ($data['id'] ?? 0);
        $activate = ($data['weekly_off_action'] ?? '') === 'activate';
        if ($brandId === '' || $id < 0 || ($id === 0 && $activate) || ($data['scope_type'] ?? '') !== 'company') throw new \RuntimeException('Select a company weekly-off draft.');
        $from = (string) ($data['effective_from'] ?? '');
        $to = (string) ($data['effective_to'] ?? '');
        foreach (array($from, $to) as $i => $date) {
            if ($i === 1 && $date === '') continue;
            $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$parsed || $parsed->format('Y-m-d') !== $date) throw new \RuntimeException('Enter valid effective dates.');
        }
        if (($to !== '' && $to < $from) || ($activate && $from < date('Y-m-d'))) throw new \RuntimeException('Activation must start today or later, with a valid end date.');
        $c = $data['config'] ?? array();
        $primary = (string) ($c['primary_weekly_off'] ?? '');
        $saturday = (string) ($c['saturday_rule'] ?? '');
        if (!in_array($primary, array('monday','tuesday','wednesday','thursday','friday','saturday','sunday'), true) || !in_array($saturday, array('none','all','1_3','2_4'), true) || ($primary === 'saturday' && $saturday !== 'none')) throw new \RuntimeException('Choose a valid weekly rest pattern.');
        $name = trim((string) ($data['rule_name'] ?? ''));
        if ($name === '' || strlen($name) > 120) throw new \RuntimeException('Enter a policy name up to 120 characters.');
        $lock = 'hrms_att_cfg_init_' . sha1($brandId);
        $got = $this->fetchOne('SELECT GET_LOCK(?, 10) AS locked', array($lock));
        if (empty($got['locked'])) throw new \RuntimeException('Company defaults are being updated. Retry shortly.');
        $rules = $this->orgTable('rules'); $sets = $this->orgTable('rule_sets');
        try {
            if (!$this->db->begin_transaction()) throw new \RuntimeException('Unable to start weekly-off transaction.');
            if ($id === 0) {
                foreach ($this->getRules($brandId,['weekly_off_policy']) as $existing) {
                    if (($existing['scope_type']??'')==='company' && strcasecmp(trim((string)$existing['rule_name']),$name)===0) throw new \RuntimeException('A weekly-off policy with this name already exists.');
                }
                $code='AV2_WEEKLY_CUSTOM_'.strtoupper(substr(hash('sha256',strtolower($name)),0,32));
                $setId=$this->saveRuleSet($brandId,['rule_set_name'=>$name.' · Company','rule_set_code'=>$code.'_SET','scope_type'=>'company','effective_from'=>$from,'effective_to'=>$to,'status'=>'draft'],$actorId);
                if (!$setId) throw new \RuntimeException('Unable to create weekly-off draft.');
                $id=$this->saveRule($brandId,['rule_set_id'=>$setId,'rule_type'=>'weekly_off_policy','rule_code'=>$code,'rule_name'=>$name,'status'=>'draft','config'=>['_origin'=>'company','_custom_weekly_draft'=>1,'primary_weekly_off'=>$primary,'saturday_rule'=>$saturday,'paid_weekly_off'=>!empty($c['paid_weekly_off'])?1:0]],$actorId);
                if (!$id || !$this->db->commit()) throw new \RuntimeException('Unable to save weekly-off draft.');
                return ['rule_id'=>$id,'rule_set_id'=>$setId];
            }
            $rule = $this->fetchOne("SELECT * FROM {$rules} WHERE brand_id = ? AND id = ? FOR UPDATE", array($brandId,$id));
            $setId = (int) ($rule['rule_set_id'] ?? 0);
            $set = $this->fetchOne("SELECT * FROM {$sets} WHERE brand_id = ? AND id = ? FOR UPDATE", array($brandId,$setId));
            if (($rule['rule_type'] ?? '') !== 'weekly_off_policy' || ($rule['status'] ?? '') !== 'draft' || ($set['status'] ?? '') !== 'draft' || ($set['scope_type'] ?? '') !== 'company') throw new \RuntimeException('Only independent company weekly-off drafts can be edited here.');
            $siblings = $this->fetchAll("SELECT id FROM {$rules} WHERE brand_id = ? AND rule_set_id = ? FOR UPDATE", array($brandId,$setId));
            if (count($siblings) !== 1 || (int)$siblings[0]['id'] !== $id) throw new \RuntimeException('This policy shares a rule set; use the existing policy editor.');
            $config = $this->decodeJson($rule['config_json'] ?? '{}');
            if (strpos((string) ($config['_template_id'] ?? ''), 'weekly_off.') !== 0 && empty($config['_custom_weekly_draft'])) throw new \RuntimeException('Only independent weekly-off drafts use this action.');
            unset($config['weekly_offs']);
            $config['primary_weekly_off'] = $primary; $config['saturday_rule'] = $saturday; $config['paid_weekly_off'] = !empty($c['paid_weekly_off']) ? 1 : 0;
            if ($activate) {
                // Never shorten a shared rule set or silently replace a scheduled policy.
                $overlap = $this->fetchAll("SELECT rs.*, r.id AS weekly_rule_id FROM {$sets} rs INNER JOIN {$rules} r ON r.rule_set_id = rs.id AND r.brand_id = rs.brand_id WHERE rs.brand_id = ? AND rs.scope_type = 'company' AND rs.status = 'active' AND r.status = 'active' AND r.rule_type = 'weekly_off_policy' AND (rs.effective_to IS NULL OR rs.effective_to >= ?) AND (? = '' OR rs.effective_from <= ?) FOR UPDATE", array($brandId,$from,$to,$to));
                if (count($overlap) > 1) throw new \RuntimeException('Multiple overlapping company policies exist. Resolve their dates before activating this draft.');
                foreach ($overlap as $old) {
                    if ((string)$old['effective_from'] >= $from) throw new \RuntimeException('A current or scheduled policy starts on or after this date. Choose a later date or review that policy.');
                    $oldId = (int)$old['id'];
                    $oldSiblings = $this->fetchAll("SELECT id FROM {$rules} WHERE brand_id = ? AND rule_set_id = ? FOR UPDATE", array($brandId,$oldId));
                    if (count($oldSiblings) !== 1) throw new \RuntimeException('The previous weekly-off policy shares a rule set. Review it in the existing policy editor before activating another.');
                    if ($to !== '') throw new \RuntimeException('Use an open-ended effective period when replacing an existing company policy, to avoid a coverage gap.');
                    $end = (new \DateTimeImmutable($from))->modify('-1 day')->format('Y-m-d');
                    $change = array('effective_to'=>$end,'updated_by_user_id'=>$actorId);
                    if (!$this->updateRows($sets,$change,array('brand_id'=>$brandId,'id'=>$oldId))) throw new \RuntimeException('Unable to close the previous policy.');
                    $this->addRuleAudit($brandId,'update',array('rule_set_id'=>$oldId,'rule_id'=>(int)$old['weekly_rule_id'],'old'=>$old,'new'=>$change,'user_id'=>$actorId,'reason'=>'Weekly-off replacement effective '.$from));
                }
            }
            $status = $activate ? 'active' : 'draft';
            $setData = array_merge($set,array('id'=>$setId,'rule_set_name'=>$name.' · Company','effective_from'=>$from,'effective_to'=>$to,'status'=>$status));
            if ($this->saveRuleSet($brandId,$setData,$actorId) !== $setId) throw new \RuntimeException('Unable to save weekly-off policy dates.');
            if ($this->saveRule($brandId,array('id'=>$id,'rule_set_id'=>$setId,'rule_type'=>'weekly_off_policy','rule_name'=>$name,'rule_code'=>$rule['rule_code'],'config'=>$config,'status'=>$status,'notes'=>$rule['notes'] ?? ''),$actorId) !== $id) throw new \RuntimeException('Unable to save weekly-off policy.');
            $this->db->commit();
            return array('rule_id'=>$id,'rule_set_id'=>$setId);
        } catch (\Throwable $e) {
            $this->db->rollback(); throw $e;
        } finally { $this->fetchOne('SELECT RELEASE_LOCK(?) AS released',array($lock)); }
    }

    /**
     * @param array<string,mixed> $template
     * @return array<string,mixed>
     */
    private function createOrgRule($brandId, array $template, int $actorId): array
    {
        $ruleType = (string) ($template['rule_type'] ?? '');
        if ($ruleType === '') {
            throw new \RuntimeException('Template is missing rule_type.');
        }
        $status = (string) ($template['status_on_create'] ?? 'draft');
        if ($status === 'active' && ($ruleType !== 'attendance_policy' && $this->hasLegacyAttendanceSettings($brandId, $ruleType) || ($ruleType === 'weekly_off_policy' && $this->hasCompanyWidePolicyFamily($brandId, $ruleType)))) $status = 'draft';
        $config = is_array($template['config'] ?? null) ? $template['config'] : array();
        $config['_template_id'] = (string) $template['template_id'];
        $config['_origin'] = 'system_template';
        // Attendance policies: only Standard may become the company default, and only when the company has none.
        // Every other starter is saved as an available (assignable, non-resolving) definition.
        $setStatus = $status === 'active' ? 'active' : 'draft';
        if ($ruleType === 'attendance_policy') {
            $config['_policy_key'] = (string) $template['template_id'];
            $becomesDefault = $status === 'active'
                && (string) $template['template_id'] === 'attendance.standard'
                && !$this->hasCompanyAttendanceDefault($brandId);
            $setStatus = $becomesDefault ? 'active' : ($status === 'active' ? 'inactive' : 'draft');
        }

        $setId = $this->saveRuleSet($brandId, array(
            'rule_set_name' => $template['name'] . ' · Company',
            'rule_set_code' => AttendanceConfigTemplateCatalogue::ruleCode((string) $template['template_id']) . '_SET',
            'scope_type' => 'company',
            'effective_from' => date('Y-m-d'),
            'status' => $setStatus,
            'notes' => 'system_template:' . $template['template_id'],
        ), $actorId);
        if ($setId <= 0) {
            throw new \RuntimeException('Unable to create rule set for template.');
        }
        $ruleId = $this->saveRule($brandId, array(
            'rule_set_id' => $setId,
            'rule_type' => $ruleType,
            'rule_name' => $template['name'],
            'rule_code' => (string) $template['code'],
            'config' => $config,
            'status' => $status,
            'notes' => 'system_template:' . $template['template_id'],
        ), $actorId);
        if ($ruleId <= 0) {
            throw new \RuntimeException('Unable to create rule for template.');
        }

        return array('type' => 'org_rule', 'rule_id' => $ruleId, 'rule_set_id' => $setId, 'rule_type' => $ruleType);
    }

    /**
     * @param array<string,mixed> $expected
     * @param array<string,mixed> $actual
     * @param array<int,string> $skipKeys
     */
    private function configDiffers(array $expected, array $actual, array $skipKeys = array()): bool
    {
        $skip = array_fill_keys($skipKeys, true);
        $skip['_template_id'] = true;
        $skip['_origin'] = true;
        foreach ($expected as $key => $value) {
            if (isset($skip[$key])) {
                continue;
            }
            if (!array_key_exists($key, $actual)) {
                return true;
            }
            if (is_float($value) || is_float($actual[$key])) {
                if (abs((float) $value - (float) $actual[$key]) > 0.0001) {
                    return true;
                }
                continue;
            }
            if ((string) $value !== (string) $actual[$key]) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param array<string,array<string,mixed>> $items
     * @return array<string,int>
     */
    private function summarizeStates(array $items): array
    {
        $summary = array(
            'configured' => 0,
            'missing' => 0,
            'customized' => 0,
            'draft' => 0,
            'inactive' => 0,
            'reference' => 0,
        );
        foreach ($items as $item) {
            $state = (string) ($item['state'] ?? 'missing');
            if (!isset($summary[$state])) {
                $summary[$state] = 0;
            }
            $summary[$state]++;
        }
        return $summary;
    }

  /**
   * @param array<string,mixed> $meta
   */
    private function writeInitLog($brandId, string $templateId, string $action, int $actorId, array $meta = array()): void
    {
        if (!$this->tableExists('hrms_attendance_config_init')) {
            return;
        }
        $existing = $this->fetchOne(
            'SELECT id FROM hrms_attendance_config_init WHERE brand_id = ? AND template_id = ? LIMIT 1',
            array($brandId, $templateId)
        );
        $row = array(
            'brand_id' => $brandId,
            'template_id' => $templateId,
            'action' => $action,
            'actor_user_id' => $actorId > 0 ? $actorId : null,
            'meta_json' => json_encode($meta),
        );
        if (!empty($existing['id'])) {
            $row['created_at'] = $this->now();
            if (!$this->updateRows('hrms_attendance_config_init', $row, array('id' => (int) $existing['id']))) throw new \RuntimeException('Unable to record default initialization.');
            return;
        }
        $row['created_at'] = $this->now();
        if ($this->insertRow('hrms_attendance_config_init', $row) <= 0) throw new \RuntimeException('Unable to record default initialization.');
    }

    protected function fetchAll(string $sql, array $params = []): array
    {
        $this->setLastSqlError('');
        $rows = parent::fetchAll($sql, $params);
        if ($this->lastSqlError() !== '') throw new \RuntimeException('Unable to read or verify the existing attendance configuration. Check the HRMS database schema.');
        return $rows;
    }

    private function setup(): EmployeeAttendanceSetupService
    {
        if ($this->setupService === null) {
            $this->setupService = new EmployeeAttendanceSetupService();
        }
        return $this->setupService;
    }

    private function tableExists(string $table): bool
    {
        if (strpos($table, '.') !== false) {
            $parts = explode('.', $table, 2);
            $row = parent::fetchOne(
                'SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
                array($parts[0], $parts[1])
            );
            return (int) ($row['c'] ?? 0) > 0;
        }
        $row = parent::fetchOne(
            'SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            array($table)
        );
        return (int) ($row['c'] ?? 0) > 0;
    }
}