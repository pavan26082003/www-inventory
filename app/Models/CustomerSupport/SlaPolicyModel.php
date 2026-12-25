<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Build 13 SLA policy persistence.
 *
 * cs_sla_policies is the EXISTING policy master and stays authoritative.
 * Build 13 attributes live in the additive companion tables:
 *
 *     cs_sla_policy_settings  (1:1 - calendar, timing mode, ordering, warning)
 *     cs_sla_policy_targets   (1:N - first response / next response / resolution)
 *     cs_sla_policy_scopes    (1:N - priority / product / customer / company / team)
 *
 * PHP 7.4.33 compatible.
 */
class SlaPolicyModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_sla_policies';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    const METRIC_FIRST_RESPONSE = 'FIRST_RESPONSE';
    const METRIC_NEXT_RESPONSE = 'NEXT_RESPONSE';
    const METRIC_RESOLUTION = 'RESOLUTION';

    const SCOPE_PRIORITY = 'PRIORITY';
    const SCOPE_PRODUCT = 'PRODUCT';
    const SCOPE_CUSTOMER = 'CUSTOMER';
    const SCOPE_CUSTOMER_COMPANY = 'CUSTOMER_COMPANY';
    const SCOPE_TEAM = 'TEAM';

    public function __construct()
    {
        parent::__construct();
    }

    public static function metrics()
    {
        return array(
            self::METRIC_FIRST_RESPONSE,
            self::METRIC_NEXT_RESPONSE,
            self::METRIC_RESOLUTION
        );
    }

    public static function scopeTypes()
    {
        return array(
            self::SCOPE_PRIORITY,
            self::SCOPE_PRODUCT,
            self::SCOPE_CUSTOMER,
            self::SCOPE_CUSTOMER_COMPANY,
            self::SCOPE_TEAM
        );
    }

    /**
     * Specificity weights used by the deterministic policy matcher.
     * Narrower dimensions outrank broader ones.
     */
    public static function scopeWeights()
    {
        return array(
            self::SCOPE_CUSTOMER => 16,
            self::SCOPE_CUSTOMER_COMPANY => 8,
            self::SCOPE_PRODUCT => 4,
            self::SCOPE_TEAM => 2,
            self::SCOPE_PRIORITY => 1
        );
    }

    protected function brandId()
    {
        return (int) BrandContext::current()->getBrandId();
    }

    /**
     * Build 13 companion tables installed?
     */
    public function isReady()
    {
        foreach (array(
            'cs_sla_policies',
            'cs_sla_policy_settings',
            'cs_sla_policy_targets',
            'cs_sla_policy_scopes'
        ) as $table) {
            if (!$this->db->tableExists($table)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Every policy visible in the current brand, including global policies,
     * with Build 13 settings, targets and scopes attached.
     */
    public function listPolicies($activeOnly = false)
    {
        if (!$this->db->tableExists('cs_sla_policies')) {
            return array();
        }

        $builder = $this->db->table('cs_sla_policies')
            ->where('deleted_at IS NULL', null, false)
            ->groupStart()
            ->where('workspace_id', $this->brandId())
            ->orWhere('workspace_id IS NULL', null, false)
            ->groupEnd();

        if ($activeOnly) {
            $builder->where('status', 'Active');
        }

        $policies = $builder
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($policies) || !$this->isReady()) {
            return $this->decorateWithoutBuild13($policies);
        }

        $policyIds = array();

        foreach ($policies as $policy) {
            $policyIds[] = (int) $policy['id'];
        }

        $settings = $this->settingsFor($policyIds);
        $targets = $this->targetsFor($policyIds);
        $scopes = $this->scopesFor($policyIds);

        foreach ($policies as $index => $policy) {
            $policyId = (int) $policy['id'];

            $policies[$index]['settings'] = isset($settings[$policyId])
                ? $settings[$policyId]
                : $this->defaultSettings($policyId, $policy);

            $policies[$index]['targets'] = $this->mergeTargets(
                $policy,
                isset($targets[$policyId]) ? $targets[$policyId] : array()
            );

            $policies[$index]['scopes'] = isset($scopes[$policyId])
                ? $scopes[$policyId]
                : array();
        }

        return $this->sortByPrecedence($policies);
    }

    protected function decorateWithoutBuild13(array $policies)
    {
        foreach ($policies as $index => $policy) {
            $policies[$index]['settings'] = $this->defaultSettings(
                (int) $policy['id'],
                $policy
            );
            $policies[$index]['targets'] = $this->mergeTargets($policy, array());
            $policies[$index]['scopes'] = array();
        }

        return $policies;
    }

    public function getPolicy($policyId)
    {
        $policyId = (int) $policyId;

        if ($policyId <= 0 || !$this->db->tableExists('cs_sla_policies')) {
            return null;
        }

        $policy = $this->db->table('cs_sla_policies')
            ->where('id', $policyId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$policy) {
            return null;
        }

        if (!$this->isReady()) {
            $decorated = $this->decorateWithoutBuild13(array($policy));

            return $decorated[0];
        }

        $settings = $this->settingsFor(array($policyId));
        $targets = $this->targetsFor(array($policyId));
        $scopes = $this->scopesFor(array($policyId));

        $policy['settings'] = isset($settings[$policyId])
            ? $settings[$policyId]
            : $this->defaultSettings($policyId, $policy);
        $policy['targets'] = $this->mergeTargets(
            $policy,
            isset($targets[$policyId]) ? $targets[$policyId] : array()
        );
        $policy['scopes'] = isset($scopes[$policyId]) ? $scopes[$policyId] : array();

        return $policy;
    }

    protected function settingsFor(array $policyIds)
    {
        if (empty($policyIds)) {
            return array();
        }

        $rows = $this->db->table('cs_sla_policy_settings')
            ->whereIn('sla_policy_id', $policyIds)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getResultArray();

        $map = array();

        foreach ($rows as $row) {
            $map[(int) $row['sla_policy_id']] = $row;
        }

        return $map;
    }

    protected function targetsFor(array $policyIds)
    {
        if (empty($policyIds)) {
            return array();
        }

        $rows = $this->db->table('cs_sla_policy_targets')
            ->whereIn('sla_policy_id', $policyIds)
            ->where('status', 'Active')
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getResultArray();

        $map = array();

        foreach ($rows as $row) {
            $policyId = (int) $row['sla_policy_id'];

            if (!isset($map[$policyId])) {
                $map[$policyId] = array();
            }

            $map[$policyId][(string) $row['metric']] = $row;
        }

        return $map;
    }

    protected function scopesFor(array $policyIds)
    {
        if (empty($policyIds)) {
            return array();
        }

        $rows = $this->db->table('cs_sla_policy_scopes')
            ->whereIn('sla_policy_id', $policyIds)
            ->get()
            ->getResultArray();

        $map = array();

        foreach ($rows as $row) {
            $policyId = (int) $row['sla_policy_id'];
            $type = (string) $row['scope_type'];

            if (!isset($map[$policyId])) {
                $map[$policyId] = array();
            }

            if (!isset($map[$policyId][$type])) {
                $map[$policyId][$type] = array();
            }

            $map[$policyId][$type][] = (string) $row['scope_value'];
        }

        return $map;
    }

    protected function defaultSettings($policyId, array $policy)
    {
        return array(
            'id' => null,
            'sla_policy_id' => (int) $policyId,
            'business_calendar_id' => null,
            'timing_mode' => '24X7',
            'priority_order' => 100,
            'warning_minutes' => 30,
            'notes' => null
        );
    }

    /**
     * Target minutes for each metric. Build 13 target rows win, otherwise the
     * existing cs_sla_policies columns are used so current policies keep the
     * exact behaviour they have today. Next response falls back to the
     * first-response target when no explicit target exists.
     */
    protected function mergeTargets(array $policy, array $targetRows)
    {
        $firstResponse = isset($policy['first_response_minutes'])
            ? (int) $policy['first_response_minutes']
            : 0;
        $resolution = isset($policy['resolution_minutes'])
            ? (int) $policy['resolution_minutes']
            : 0;

        $merged = array(
            self::METRIC_FIRST_RESPONSE => array(
                'target_minutes' => $firstResponse,
                'warning_minutes' => null,
                'source' => 'POLICY_COLUMN'
            ),
            self::METRIC_NEXT_RESPONSE => array(
                'target_minutes' => $firstResponse,
                'warning_minutes' => null,
                'source' => 'FIRST_RESPONSE_FALLBACK'
            ),
            self::METRIC_RESOLUTION => array(
                'target_minutes' => $resolution,
                'warning_minutes' => null,
                'source' => 'POLICY_COLUMN'
            )
        );

        foreach ($targetRows as $metric => $row) {
            if (!isset($merged[$metric])) {
                continue;
            }

            $merged[$metric] = array(
                'target_minutes' => (int) $row['target_minutes'],
                'warning_minutes' => isset($row['warning_minutes'])
                    && $row['warning_minutes'] !== null
                    ? (int) $row['warning_minutes']
                    : null,
                'source' => 'BUILD13_TARGET'
            );
        }

        return $merged;
    }

    /**
     * Deterministic ordering: administrator priority_order first, then
     * brand-specific before global, then id. Never database return order.
     */
    protected function sortByPrecedence(array $policies)
    {
        usort($policies, function ($left, $right) {
            $leftOrder = isset($left['settings']['priority_order'])
                ? (int) $left['settings']['priority_order']
                : 100;
            $rightOrder = isset($right['settings']['priority_order'])
                ? (int) $right['settings']['priority_order']
                : 100;

            if ($leftOrder !== $rightOrder) {
                return $leftOrder < $rightOrder ? -1 : 1;
            }

            $leftBrand = empty($left['workspace_id']) ? 0 : 1;
            $rightBrand = empty($right['workspace_id']) ? 0 : 1;

            if ($leftBrand !== $rightBrand) {
                return $leftBrand > $rightBrand ? -1 : 1;
            }

            $leftId = (int) $left['id'];
            $rightId = (int) $right['id'];

            if ($leftId === $rightId) {
                return 0;
            }

            return $leftId < $rightId ? -1 : 1;
        });

        return $policies;
    }

    /**
     * Persist policy master row plus Build 13 companion rows.
     */
    public function savePolicy(array $data, array $targets, array $scopes, $actorId = null)
    {
        if (!$this->isReady()) {
            throw new \RuntimeException(
                'Build 13 SLA policy tables are not installed. Run build_13_advanced_sla.sql.'
            );
        }

        $policyId = isset($data['id']) ? (int) $data['id'] : 0;
        $name = trim((string) (isset($data['name']) ? $data['name'] : ''));

        if ($name === '') {
            throw new \InvalidArgumentException('Policy name is required.');
        }

        $now = date('Y-m-d H:i:s');
        $status = isset($data['status']) && (string) $data['status'] === 'Inactive'
            ? 'Inactive'
            : 'Active';

        $firstResponse = isset($targets[self::METRIC_FIRST_RESPONSE]['target_minutes'])
            ? max(0, (int) $targets[self::METRIC_FIRST_RESPONSE]['target_minutes'])
            : 0;
        $resolution = isset($targets[self::METRIC_RESOLUTION]['target_minutes'])
            ? max(0, (int) $targets[self::METRIC_RESOLUTION]['target_minutes'])
            : 0;

        /*
         * The existing columns stay in sync so the Build 08 engine, existing
         * dashboards and existing reports keep reading correct values.
         */
        $policyPayload = array(
            'name' => $name,
            'status' => $status,
            'first_response_minutes' => $firstResponse > 0 ? $firstResponse : null,
            'resolution_minutes' => $resolution > 0 ? $resolution : null,
            'updated_by_id' => $actorId !== null ? (string) $actorId : null,
            'updated_at' => $now
        );

        $priorityScope = isset($scopes[self::SCOPE_PRIORITY])
            && is_array($scopes[self::SCOPE_PRIORITY])
            ? array_values($scopes[self::SCOPE_PRIORITY])
            : array();

        $policyPayload['priority'] = count($priorityScope) === 1
            ? (string) $priorityScope[0]
            : null;

        if (isset($data['escalation_minutes'])) {
            $escalation = (int) $data['escalation_minutes'];
            $policyPayload['escalation_minutes'] = $escalation > 0 ? $escalation : null;
        }

        if ($policyId > 0) {
            $this->db->table('cs_sla_policies')
                ->where('id', $policyId)
                ->where('deleted_at IS NULL', null, false)
                ->update($policyPayload);
        } else {
            $policyPayload['workspace_id'] = $this->requireWorkspaceId();
            $policyPayload['created_by_id'] = $actorId !== null ? (string) $actorId : null;
            $policyPayload['created_at'] = $now;

            $this->db->table('cs_sla_policies')->insert($policyPayload);
            $policyId = (int) $this->db->insertID();
        }

        if ($policyId <= 0) {
            throw new \RuntimeException('Unable to save the SLA policy.');
        }

        $this->saveSettings($policyId, $data, $actorId);
        $this->replaceTargets($policyId, $targets);
        $this->replaceScopes($policyId, $scopes);

        return $policyId;
    }

    protected function saveSettings($policyId, array $data, $actorId = null)
    {
        $now = date('Y-m-d H:i:s');
        $calendarId = isset($data['business_calendar_id'])
            ? (int) $data['business_calendar_id']
            : 0;

        $timingMode = $calendarId > 0 ? 'BUSINESS_HOURS' : '24X7';

        if (
            isset($data['timing_mode'])
            && (string) $data['timing_mode'] === '24X7'
        ) {
            $timingMode = '24X7';
        }

        $payload = array(
            'business_calendar_id' => $calendarId > 0 ? $calendarId : null,
            'timing_mode' => $timingMode,
            'priority_order' => isset($data['priority_order'])
                ? (int) $data['priority_order']
                : 100,
            'warning_minutes' => isset($data['warning_minutes'])
                ? max(0, (int) $data['warning_minutes'])
                : 30,
            'notes' => isset($data['description'])
                ? trim((string) $data['description'])
                : null,
            'updated_by_id' => $actorId !== null ? (string) $actorId : null,
            'updated_at' => $now
        );

        $existing = $this->db->table('cs_sla_policy_settings')
            ->where('sla_policy_id', (int) $policyId)
            ->get()
            ->getRowArray();

        if ($existing) {
            $payload['deleted_at'] = null;

            $this->db->table('cs_sla_policy_settings')
                ->where('id', (int) $existing['id'])
                ->update($payload);

            return (int) $existing['id'];
        }

        $payload['workspace_id'] = $this->requireWorkspaceId();
        $payload['sla_policy_id'] = (int) $policyId;
        $payload['created_by_id'] = $actorId !== null ? (string) $actorId : null;
        $payload['created_at'] = $now;

        $this->db->table('cs_sla_policy_settings')->insert($payload);

        return (int) $this->db->insertID();
    }

    protected function replaceTargets($policyId, array $targets)
    {
        $policyId = (int) $policyId;
        $now = date('Y-m-d H:i:s');

        $this->db->table('cs_sla_policy_targets')
            ->where('sla_policy_id', $policyId)
            ->delete();

        $rows = array();

        foreach (self::metrics() as $metric) {
            if (!isset($targets[$metric])) {
                continue;
            }

            $minutes = isset($targets[$metric]['target_minutes'])
                ? (int) $targets[$metric]['target_minutes']
                : 0;

            if ($minutes <= 0) {
                continue;
            }

            $warning = isset($targets[$metric]['warning_minutes'])
                && $targets[$metric]['warning_minutes'] !== ''
                && $targets[$metric]['warning_minutes'] !== null
                ? max(0, (int) $targets[$metric]['warning_minutes'])
                : null;

            $rows[] = array(
                'support_brand_id' => $this->brandId() > 0 ? $this->brandId() : null,
                'sla_policy_id' => $policyId,
                'metric' => $metric,
                'target_minutes' => $minutes,
                'warning_minutes' => $warning,
                'status' => 'Active',
                'created_at' => $now,
                'updated_at' => $now
            );
        }

        if (empty($rows)) {
            return true;
        }

        return (bool) $this->db->table('cs_sla_policy_targets')->insertBatch($rows);
    }

    protected function replaceScopes($policyId, array $scopes)
    {
        $policyId = (int) $policyId;
        $now = date('Y-m-d H:i:s');

        $this->db->table('cs_sla_policy_scopes')
            ->where('sla_policy_id', $policyId)
            ->delete();

        $rows = array();
        $seen = array();

        foreach (self::scopeTypes() as $type) {
            if (!isset($scopes[$type]) || !is_array($scopes[$type])) {
                continue;
            }

            foreach ($scopes[$type] as $value) {
                $value = trim((string) $value);

                if ($value === '') {
                    continue;
                }

                $key = $type . '|' . $value;

                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;

                $rows[] = array(
                    'support_brand_id' => $this->brandId() > 0 ? $this->brandId() : null,
                    'sla_policy_id' => $policyId,
                    'scope_type' => $type,
                    'scope_value' => $value,
                    'created_at' => $now,
                    'updated_at' => $now
                );
            }
        }

        if (empty($rows)) {
            return true;
        }

        return (bool) $this->db->table('cs_sla_policy_scopes')->insertBatch($rows);
    }

    public function softDeletePolicy($policyId, $actorId = null)
    {
        $policyId = (int) $policyId;

        if ($policyId <= 0) {
            return false;
        }

        $now = date('Y-m-d H:i:s');

        $this->db->table('cs_sla_policies')
            ->where('id', $policyId)
            ->update(array(
                'deleted_at' => $now,
                'updated_by_id' => $actorId !== null ? (string) $actorId : null,
                'updated_at' => $now
            ));

        if ($this->db->tableExists('cs_sla_policy_settings')) {
            $this->db->table('cs_sla_policy_settings')
                ->where('sla_policy_id', $policyId)
                ->update(array('deleted_at' => $now, 'updated_at' => $now));
        }

        return true;
    }
}
