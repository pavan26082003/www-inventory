<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\AuthorizationModel;
use Config\CustomerSupport_Database;

/**
 * Read-only platform diagnostics. Never sends mail or runs migrations.
 * PHP 7.4.33 compatible.
 */
class SystemHealthService
{
    public function overview()
    {
        $flags = new FeatureFlagService();
        $workers = (new WorkerHealthService())->statuses();
        $checks = array(
            'database' => $this->database(),
            'identity' => $this->identity(),
            'storage' => $this->storage(),
            'email' => $this->email($flags),
            'api' => $this->api($flags),
            'php' => $this->php(),
            'environment' => $this->environment()
        );

        return array(
            'checks' => $checks,
            'features' => $this->features($flags),
            'workers' => $workers,
            'failures' => $this->recentFailures(),
            'security' => $this->security(),
            'permissions' => $this->permissionOverview()
        );
    }

    protected function database()
    {
        $required = array('cs_tickets', 'cs_customers', 'cs_people', 'cs_settings', 'cs_worker_runs');
        $missing = array();
        try {
            $db = CustomerSupport_Database::ci();
            foreach ($required as $table) {
                if (!$db->tableExists($table)) {
                    $missing[] = $table;
                }
            }
        } catch (\Throwable $e) {
            return array('status' => 'Error', 'label' => 'Customer Support DB', 'detail' => 'Database connection failed.');
        }

        if (!empty($missing)) {
            return array(
                'status' => 'Error',
                'label' => 'Customer Support DB',
                'detail' => 'Database update required: ' . implode(', ', $missing) . '. See SQL/build_19_admin_platform_hardening.sql'
            );
        }

        return array('status' => 'Healthy', 'label' => 'Customer Support DB', 'detail' => 'Required tables are present.');
    }

    protected function identity()
    {
        try {
            $model = new \App\Models\Users_model();
            if (!is_object($model)) {
                return array('status' => 'Warning', 'label' => 'Identity DB', 'detail' => 'Users model was not available.');
            }
            return array('status' => 'Healthy', 'label' => 'Identity DB', 'detail' => 'E-Factor identity model is reachable.');
        } catch (\Throwable $e) {
            return array('status' => 'Warning', 'label' => 'Identity DB', 'detail' => 'Identity lookup is unavailable.');
        }
    }

    protected function storage()
    {
        $root = rtrim(WRITEPATH, DIRECTORY_SEPARATOR);
        if ($root === '' || !is_dir($root)) {
            return array('status' => 'Error', 'label' => 'Attachment Storage', 'detail' => 'Writable path is missing.');
        }
        if (!is_writable($root)) {
            return array('status' => 'Error', 'label' => 'Attachment Storage', 'detail' => 'Writable path is not writable.');
        }

        $probe = $root . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'customer-support';
        if (!is_dir($probe)) {
            return array('status' => 'Warning', 'label' => 'Attachment Storage', 'detail' => 'Attachment directory has not been created yet. It is created on first upload.');
        }

        return array('status' => 'Healthy', 'label' => 'Attachment Storage', 'detail' => 'WRITEPATH is writable.');
    }

    protected function email(FeatureFlagService $flags)
    {
        if (!FeatureFlagService::enabled('email')) {
            return array('status' => 'Disabled', 'label' => 'Email', 'detail' => 'Email channel feature is disabled.');
        }

        try {
            $service = new EmailChannelService();
            if (!$service->isReady()) {
                return array(
                    'status' => 'Warning',
                    'label' => 'Email',
                    'detail' => 'Database update required: Build 11 email tables. See SQL/20260917_customer_support_email_messages_v11.sql'
                );
            }
            $data = $service->getPageData();
            if (!empty($data['configuredMailbox'])) {
                return array('status' => 'Healthy', 'label' => 'Email', 'detail' => 'Mailbox configured. Passwords are never shown.');
            }
            return array('status' => 'Not Configured', 'label' => 'Email', 'detail' => 'No active support mailbox is configured.');
        } catch (\Throwable $e) {
            return array('status' => 'Warning', 'label' => 'Email', 'detail' => 'Email configuration could not be read.');
        }
    }

    protected function api(FeatureFlagService $flags)
    {
        if (!FeatureFlagService::enabled('api')) {
            return array('status' => 'Disabled', 'label' => 'API Integration', 'detail' => 'API feature is disabled.');
        }

        try {
            $db = CustomerSupport_Database::ci();
            if (!$db->tableExists('cs_integration_clients')) {
                return array(
                    'status' => 'Warning',
                    'label' => 'API Integration',
                    'detail' => 'Database update required: SQL/build_18_cross_module_api.sql'
                );
            }
            return array('status' => 'Healthy', 'label' => 'API Integration', 'detail' => 'Integration tables are ready.');
        } catch (\Throwable $e) {
            return array('status' => 'Warning', 'label' => 'API Integration', 'detail' => 'API tables could not be checked.');
        }
    }

    protected function php()
    {
        $version = PHP_VERSION;
        $status = version_compare($version, '7.4.0', '>=') ? 'Healthy' : 'Warning';
        return array(
            'status' => $status,
            'label' => 'PHP',
            'detail' => 'Running PHP ' . $version . '. Required application target is 7.4.33.'
        );
    }

    protected function environment()
    {
        $env = defined('ENVIRONMENT') ? ENVIRONMENT : (getenv('CI_ENVIRONMENT') ? getenv('CI_ENVIRONMENT') : 'unknown');
        $csrf = false;
        try {
            $csrf = !empty(config('App')->csrf_protection);
        } catch (\Throwable $e) {
        }

        $status = (strtolower((string) $env) === 'development') ? 'Warning' : 'Healthy';
        return array(
            'status' => $status,
            'label' => 'Environment',
            'detail' => 'Environment: ' . $env . '. CSRF protection: ' . ($csrf ? 'enabled' : 'application flag off')
        );
    }

    protected function features(FeatureFlagService $flags)
    {
        $keys = array('email', 'kb', 'help_center', 'csat', 'analytics', 'notifications', 'api');
        $out = array();
        foreach ($keys as $key) {
            $out[$key] = FeatureFlagService::enabled($key) ? 'Enabled' : 'Disabled';
        }

        return $out;
    }

    protected function recentFailures()
    {
        $out = array(
            'workers' => array(),
            'automation' => array(),
            'notifications' => array(),
            'api' => array()
        );

        try {
            $out['workers'] = (new WorkerHealthService())->history('', 8);
        } catch (\Throwable $e) {
        }

        try {
            $out['automation'] = (new AutomationService())->listRuns(8);
        } catch (\Throwable $e) {
        }

        try {
            $model = new \App\Models\CustomerSupport\NotificationModel();
            if (method_exists($model, 'listDeliveries')) {
                $out['notifications'] = $model->listDeliveries(array('status' => 'FAILED'), 8, 0);
            }
        } catch (\Throwable $e) {
        }

        try {
            $out['api'] = (new IntegrationAuditService())->listRecent(8);
        } catch (\Throwable $e) {
        }

        return $out;
    }

    protected function security()
    {
        $items = array();
        $items[] = array(
            'label' => 'Admin permissions',
            'status' => $this->permissionExists('admin.settings.manage') ? 'Healthy' : 'Warning',
            'detail' => 'admin.settings.manage must be assigned only to Owner/Admin.'
        );
        $items[] = array(
            'label' => 'API authentication',
            'status' => 'Healthy',
            'detail' => 'Build 18 requires a hashed secret. There is no UI to disable API auth.'
        );
        $items[] = array(
            'label' => 'Sensitive config',
            'status' => 'Healthy',
            'detail' => 'SMTP passwords and API secrets are never rendered by Administration.'
        );

        return $items;
    }

    protected function permissionExists($key)
    {
        try {
            $model = new AuthorizationModel();
            $db = CustomerSupport_Database::ci();
            $row = $db->table('cs_permissions')->where('permission_key', $key)->get()->getRowArray();
            return !empty($row);
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function permissionOverview()
    {
        try {
            $db = CustomerSupport_Database::ci();
            $roles = $db->table('cs_roles r')
                ->select('r.role_key, r.role_name, COUNT(rp.permission_id) AS permission_count', false)
                ->join('cs_role_permissions rp', 'rp.role_id = r.id', 'left')
                ->groupBy('r.id, r.role_key, r.role_name')
                ->orderBy('r.role_name', 'ASC')
                ->get()
                ->getResultArray();

            $high = $db->table('cs_role_permissions rp')
                ->select('r.role_key, p.permission_key')
                ->join('cs_roles r', 'r.id = rp.role_id', 'inner')
                ->join('cs_permissions p', 'p.id = rp.permission_id', 'inner')
                ->like('p.permission_key', 'admin.', 'after')
                ->orLike('p.permission_key', '.manage', 'before')
                ->orWhere('p.permission_key', 'integration.manage')
                ->orWhere('p.permission_key', 'analytics.admin')
                ->get()
                ->getResultArray();

            return array('roles' => $roles, 'high_privilege' => $high);
        } catch (\Throwable $e) {
            return array('roles' => array(), 'high_privilege' => array());
        }
    }

    public function moduleSummaries()
    {
        $out = array();

        try {
            $sla = new TicketSlaAdvancedService();
            $out['sla'] = array(
                'ready' => $sla->isReady(),
                'link' => site_url('customer-support/sla')
            );
        } catch (\Throwable $e) {
            $out['sla'] = array('ready' => false, 'link' => site_url('customer-support/sla'));
        }

        try {
            $auto = new AutomationService();
            $out['automation'] = array('ready' => $auto->isReady(), 'link' => site_url('customer-support/automation'));
        } catch (\Throwable $e) {
            $out['automation'] = array('ready' => false, 'link' => site_url('customer-support/automation'));
        }

        try {
            $kb = new KnowledgeBaseService();
            $out['kb'] = array('ready' => $kb->isReady(), 'link' => site_url('customer-support/knowledge'));
        } catch (\Throwable $e) {
            $out['kb'] = array('ready' => false, 'link' => site_url('customer-support/knowledge'));
        }

        try {
            $csat = new CsatService();
            $out['csat'] = array(
                'ready' => $csat->isReady(),
                'settings' => $csat->isReady() ? $csat->getSettings() : array(),
                'link' => site_url('customer-support/happiness')
            );
        } catch (\Throwable $e) {
            $out['csat'] = array('ready' => false, 'settings' => array(), 'link' => site_url('customer-support/happiness'));
        }

        $out['email'] = array('link' => site_url('customer-support/email'));
        $out['notifications'] = array('link' => site_url('customer-support/administration?section=notifications'));
        $out['analytics'] = array('link' => site_url('customer-support/analytics'));
        $out['integrations'] = array('link' => site_url('customer-support/integrations'));

        return $out;
    }
}
