<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\SettingAuditModel;
use App\Models\CustomerSupport\SettingsModel;

/**
 * Sparse Customer Support settings. Existing module tables remain authoritative.
 * PHP 7.4.33 compatible.
 */
class SettingsService
{
    /** @var SettingsModel */
    protected $model;

    /** @var SettingAuditModel */
    protected $audit;

    public function __construct()
    {
        $this->model = new SettingsModel();
        $this->audit = new SettingAuditModel();
    }

    public function isReady()
    {
        return $this->model->isReady();
    }

    public function defaults()
    {
        return array(
            'tickets' => array(
                'default_priority' => array('value' => 'Medium', 'type' => 'string'),
                'attachment_max_mb' => array('value' => '10', 'type' => 'int'),
                'attachment_max_count' => array('value' => '5', 'type' => 'int')
            ),
            'portal' => array(
                'enabled' => array('value' => '1', 'type' => 'bool'),
                'company_tickets' => array('value' => '1', 'type' => 'bool'),
                'attachments' => array('value' => '1', 'type' => 'bool'),
                'welcome' => array('value' => '', 'type' => 'string')
            ),
            'customer_help' => array(
                'link_expiry_days' => array('value' => '90', 'type' => 'int')
            ),
            'features' => array(
                'email' => array('value' => '1', 'type' => 'bool'),
                'kb' => array('value' => '1', 'type' => 'bool'),
                'help_center' => array('value' => '1', 'type' => 'bool'),
                'csat' => array('value' => '1', 'type' => 'bool'),
                'analytics' => array('value' => '1', 'type' => 'bool'),
                'notifications' => array('value' => '1', 'type' => 'bool'),
                'api' => array('value' => '1', 'type' => 'bool')
            ),
            'retention' => array(
                'notification_deliveries_days' => array('value' => '180', 'type' => 'int'),
                'worker_runs_days' => array('value' => '90', 'type' => 'int'),
                'integration_requests_days' => array('value' => '90', 'type' => 'int'),
                'automation_runs_days' => array('value' => '180', 'type' => 'int'),
                'report_runs_days' => array('value' => '90', 'type' => 'int')
            ),
            'workers' => array(
                'sla_interval_minutes' => array('value' => '5', 'type' => 'int'),
                'automation_interval_minutes' => array('value' => '15', 'type' => 'int'),
                'csat_interval_minutes' => array('value' => '15', 'type' => 'int'),
                'email_interval_minutes' => array('value' => '5', 'type' => 'int')
            ),
            'ui' => array(
                'default_density' => array('value' => 'comfortable', 'type' => 'string'),
                'default_sidebar' => array('value' => 'expanded', 'type' => 'string'),
                'landing_support_agent' => array('value' => 'my-work', 'type' => 'string'),
                'landing_support_specialist' => array('value' => 'my-work', 'type' => 'string'),
                'landing_product_expert' => array('value' => 'my-work', 'type' => 'string'),
                'landing_support_manager' => array('value' => 'dashboard', 'type' => 'string'),
                'landing_support_admin' => array('value' => 'dashboard', 'type' => 'string'),
                'landing_owner' => array('value' => 'dashboard', 'type' => 'string')
            )
        );
    }

    public function get($group, $key, $default = null)
    {
        $catalog = $this->defaults();
        if ($default === null && isset($catalog[$group][$key]['value'])) {
            $default = $catalog[$group][$key]['value'];
        }

        if (!$this->isReady()) {
            return $default;
        }

        try {
            $row = $this->model->getRow(
                (int) BrandContext::current()->getBrandId(),
                $group,
                $key
            );
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support settings read failed: ' . $e->getMessage());
            return $default;
        }

        if (!$row) {
            return $default;
        }

        $type = isset($row['value_type']) ? (string) $row['value_type'] : 'string';
        if ($type === '' || $type === 'string') {
            $catalog = $this->defaults();
            if (isset($catalog[$group][$key]['type'])) {
                $type = (string) $catalog[$group][$key]['type'];
            }
        }

        if (array_key_exists('setting_value_json', $row) && !array_key_exists('setting_value', $row)) {
            $decoded = json_decode((string) $row['setting_value_json'], true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return $default;
            }

            return $this->cast($decoded, $type);
        }

        return $this->cast(
            isset($row['setting_value']) ? $row['setting_value'] : $default,
            isset($row['value_type']) ? $row['value_type'] : $type
        );
    }

    public function group($group)
    {
        $defaults = isset($this->defaults()[$group]) ? $this->defaults()[$group] : array();
        $out = array();
        foreach ($defaults as $key => $meta) {
            $out[$key] = $this->get($group, $key, $meta['value']);
        }

        return $out;
    }

    public function saveGroup($group, array $values, array $actor = array(), $source = 'admin')
    {
        $group = trim((string) $group);
        $catalog = $this->defaults();
        if (!isset($catalog[$group])) {
            throw new \InvalidArgumentException('Unknown settings group.');
        }

        $normalized = $this->validateGroup($group, $values);
        $this->model->db->transBegin();

        try {
            foreach ($normalized as $key => $item) {
                $previous = $this->model->getRow(
                    (int) BrandContext::current()->getBrandId(),
                    $group,
                    $key
                );
                $old = $previous && isset($previous['setting_value']) ? (string) $previous['setting_value'] : (string) $catalog[$group][$key]['value'];

                $this->model->upsert(array(
                    'support_brand_id' => (int) BrandContext::current()->getBrandId(),
                    'setting_group' => $group,
                    'setting_key' => $key,
                    'setting_value' => (string) $item['value'],
                    'value_type' => $item['type'],
                    'is_sensitive' => 0,
                    'updated_by' => isset($actor['factor_user_id']) ? (string) $actor['factor_user_id'] : null,
                    'created_by' => isset($actor['factor_user_id']) ? (string) $actor['factor_user_id'] : null,
                    'updated_at' => date('Y-m-d H:i:s'),
                    'created_at' => date('Y-m-d H:i:s')
                ));

                if ((string) $old !== (string) $item['value']) {
                    $this->audit->insertAudit(array(
                        'support_brand_id' => (int) BrandContext::current()->getBrandId(),
                        'setting_group' => $group,
                        'setting_key' => $key,
                        'old_value' => $this->auditValue($old, !empty($item['sensitive'])),
                        'new_value' => $this->auditValue($item['value'], !empty($item['sensitive'])),
                        'changed_by_person_id' => !empty($actor['person_id']) ? (int) $actor['person_id'] : null,
                        'changed_by_factor_user_id' => isset($actor['factor_user_id']) ? (string) $actor['factor_user_id'] : null,
                        'source' => $source,
                        'changed_at' => date('Y-m-d H:i:s')
                    ));
                }
            }

            $this->model->db->transCommit();
        } catch (\Throwable $e) {
            $this->model->db->transRollback();
            throw $e;
        }

        return $this->group($group);
    }

    public function recordSensitiveAction($group, $key, $action, array $actor = array())
    {
        $this->audit->insertAudit(array(
            'support_brand_id' => (int) BrandContext::current()->getBrandId(),
            'setting_group' => $group,
            'setting_key' => $key,
            'old_value' => '[REDACTED]',
            'new_value' => '[REDACTED] ' . $action,
            'changed_by_person_id' => !empty($actor['person_id']) ? (int) $actor['person_id'] : null,
            'changed_by_factor_user_id' => isset($actor['factor_user_id']) ? (string) $actor['factor_user_id'] : null,
            'source' => 'admin',
            'changed_at' => date('Y-m-d H:i:s')
        ));
    }

    public function latestAudit()
    {
        $brandId = (int) BrandContext::current()->getBrandId();

        return $this->audit->latestForBrand($brandId);
    }


    public function listAudit(array $filters, $limit = 50)
    {
        return $this->audit->listRecent($filters, $limit, 0);
    }

    public function validateGroup($group, array $values)
    {
        $catalog = $this->defaults();
        $out = array();

        foreach ($catalog[$group] as $key => $meta) {
            $raw = array_key_exists($key, $values) ? $values[$key] : $meta['value'];
            $out[$key] = array(
                'value' => $this->normalizeValue($group, $key, $raw, $meta['type']),
                'type' => $meta['type'],
                'sensitive' => false
            );
        }

        if ($group === 'features') {
            if ((int) $out['help_center']['value'] === 1 && (int) $out['kb']['value'] !== 1) {
                throw new \InvalidArgumentException('Help Center requires Knowledge Base to stay enabled.');
            }
        }

        return $out;
    }

    protected function normalizeValue($group, $key, $raw, $type)
    {
        if ($type === 'bool') {
            return (!empty($raw) && (string) $raw !== '0') ? '1' : '0';
        }

        if ($type === 'int') {
            if (!is_numeric($raw)) {
                throw new \InvalidArgumentException($key . ' must be a number.');
            }
            $value = (int) $raw;
            if ($group === 'tickets' && $key === 'attachment_max_mb' && ($value < 1 || $value > 50)) {
                throw new \InvalidArgumentException('Attachment size must be between 1 and 50 MB.');
            }
            if ($group === 'tickets' && $key === 'attachment_max_count' && ($value < 1 || $value > 20)) {
                throw new \InvalidArgumentException('Attachment count must be between 1 and 20.');
            }
            if ($group === 'retention' && $value < 7) {
                throw new \InvalidArgumentException('Retention days must be at least 7.');
            }
            if ($group === 'workers' && ($value < 1 || $value > 1440)) {
                throw new \InvalidArgumentException('Worker interval must be between 1 and 1440 minutes.');
            }
            return (string) $value;
        }

        $value = trim((string) $raw);
        if ($key === 'timezone' && $value !== '' && function_exists('timezone_identifiers_list')) {
            if (!in_array($value, timezone_identifiers_list(), true)) {
                throw new \InvalidArgumentException('Timezone is not valid.');
            }
        }
        if (($key === 'default_priority') && !in_array($value, array('Critical', 'High', 'Medium', 'Low'), true)) {
            throw new \InvalidArgumentException('Priority is not valid.');
        }
        if ($key === 'default_density' && !in_array($value, array('comfortable', 'compact'), true)) {
            throw new \InvalidArgumentException('Density is not valid.');
        }
        if ($key === 'default_sidebar' && !in_array($value, array('expanded', 'compact'), true)) {
            throw new \InvalidArgumentException('Sidebar default is not valid.');
        }
        if (strpos($key, 'landing_') === 0 && !in_array($value, array('dashboard', 'my-work', 'tickets'), true)) {
            throw new \InvalidArgumentException('Landing page is not valid.');
        }
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, 500);
        }

        return substr($value, 0, 500);
    }

    protected function cast($value, $type)
    {
        if ($type === 'bool') {
            if ($value === false || $value === null) {
                return false;
            }
            if (is_string($value)) {
                $normalized = strtolower(trim($value));
                if ($normalized === '0' || $normalized === 'false' || $normalized === '') {
                    return false;
                }
            }

            return ((string) $value === '1' || $value === 1 || $value === true);
        }
        if ($type === 'int') {
            return (int) $value;
        }

        return (string) $value;
    }

    protected function auditValue($value, $sensitive)
    {
        if ($sensitive) {
            return '[REDACTED]';
        }

        $value = (string) $value;
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, 500);
        }

        return substr($value, 0, 500);
    }
}
