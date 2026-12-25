<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\AutomationService;
use App\Services\CustomerSupport\CsatWorkerService;
use App\Services\CustomerSupport\EmailChannelService;
use App\Services\CustomerSupport\FeatureFlagService;
use App\Services\CustomerSupport\IntegrationAuditService;
use App\Services\CustomerSupport\NotificationService;
use App\Services\CustomerSupport\IntegrationAuthService;
use App\Services\CustomerSupport\RetentionService;
use App\Services\CustomerSupport\SettingsService;
use App\Services\CustomerSupport\SlaWorkerService;
use App\Services\CustomerSupport\SystemHealthService;
use App\Services\CustomerSupport\TeamService;
use App\Services\CustomerSupport\WorkerHealthService;
use Config\CustomerSupportIntegrationModules;

/**
 * Build 19 administration. Configures and diagnoses existing modules.
 * PHP 7.4.33 compatible.
 */
class AdminController extends CustomerSupportBaseController
{
    public function index()
    {
        if (!$this->canSeeAdmin()) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }

        $this->requireCustomerSupportBrandId();
        $requested = trim((string) $this->request->getGet('section'));
        if ($requested === 'general') {
            return redirect()->to(site_url('customer-support/settings'));
        }
        if ($requested === 'tickets') {
            return redirect()->to(site_url('customer-support/settings/tickets'));
        }
        $moduleRedirects = array(
            'email' => 'customer-support/email',
            'sla' => 'customer-support/sla',
            'automation' => 'customer-support/automation',
            'knowledge' => 'customer-support/knowledge',
            'csat' => 'customer-support/happiness',
            'integrations' => 'customer-support/integrations'
        );
        if (isset($moduleRedirects[$requested])) {
            return redirect()->to(site_url($moduleRedirects[$requested]));
        }
        $visible = $this->visibleSections();
        if ($requested !== '' && $requested !== 'home' && !isset($visible[$requested])) {
            return redirect()->to(site_url('customer-support/administration'))
                ->with('customer_support_error', 'Access denied.');
        }
        return $this->customerSupportUiResponse($this->pagePayload());
    }

    /**
     * Administration datasets for the requested section.
     *
     * @return array
     */
    public function pagePayload()
    {
        if (!$this->canSeeAdmin()) {
            throw new \RuntimeException('Access denied.');
        }

        $this->requireCustomerSupportBrandId();
        $section = $this->requestedSection();
        $settings = new SettingsService();
        $health = new SystemHealthService();
        $workers = new WorkerHealthService();

        $data = array(
            'page' => 'administration',
            'pageTitle' => 'Administration',
            'adminSection' => $section,
            'adminSections' => $this->visibleSections(),
            'canManageSettings' => $this->canCustomerSupport('admin.settings.manage'),
            'canRunMaintenance' => $this->canCustomerSupport('admin.maintenance'),
            'canManageRetention' => $this->canCustomerSupport('admin.retention.manage'),
            'canViewAudit' => $this->canCustomerSupport('admin.audit.view'),
            'canViewHealth' => $this->canCustomerSupport('admin.health.view'),
            'portalSettings' => $settings->group('portal'),
            'featureSettings' => $settings->group('features'),
            'retentionSettings' => $settings->group('retention'),
            'workerSettings' => $settings->group('workers'),
            'adminTeams' => array(),
            'adminHealth' => array(),
            'adminDashboard' => $section === 'home' ? $this->dashboardSummary() : array(),
            'adminModules' => array(),
            'adminWorkers' => array(),
            'adminWorkerHistory' => array(),
            'adminAudit' => array(),
            'integrationClients' => array(),
            'integrationAudit' => array(),
            'integrationModules' => CustomerSupportIntegrationModules::catalog(),
            'retentionPreview' => session()->getFlashdata('cs_retention_preview'),
            'notificationDeliveries' => array(),
            'notificationAuditFilters' => array(),
            'notificationCatalog' => array(),
            'customer_support_success' => session()->getFlashdata('customer_support_success'),
            'customer_support_error' => session()->getFlashdata('customer_support_error'),
            'authorization' => $this->getCustomerSupportAuthorizationContext()
        );

        if ($section === 'overview' || $section === 'health' || $section === 'security') {
            $data['adminHealth'] = $health->overview();
        }

        if ($section === 'workers') {
            $data['adminWorkers'] = $workers->statuses();
            $data['adminWorkerHistory'] = $workers->history('', 25);
        }

        if (($section === 'overview' || $section === 'audit') && $this->canCustomerSupport('admin.audit.view')) {
            $data['adminAudit'] = $settings->listAudit(array(
                'setting_group' => $this->request->getGet('group'),
                'actor' => $this->request->getGet('actor'),
                'date_from' => $this->request->getGet('date_from'),
                'date_to' => $this->request->getGet('date_to')
            ), 50);
        }

        if ($section === 'notifications' && $this->canCustomerSupport('notification.admin')) {
            $filters = $this->notificationAuditFilters();
            $data['notificationAuditFilters'] = $filters;
            $data['notificationCatalog'] = (new NotificationService())->eventCatalog();
            $data['notificationDeliveries'] = (new NotificationService())->listDeliveries(80, $filters);
        }

        if ($section === 'integrations') {
            try {
                $data['integrationClients'] = (new IntegrationAuthService())->listPublicClients();
                $data['integrationAudit'] = $this->canCustomerSupport('api.integration.audit')
                    ? (new IntegrationAuditService())->listRecent(20)
                    : array();
            } catch (\Throwable $e) {
            }
        }

        return $data;
    }


    protected function runEmailWorker()
    {
        $health = new WorkerHealthService();
        $runId = $health->start('email');

        try {
            $service = new EmailChannelService();
            if (!$service->isReady()) {
                throw new \RuntimeException('Email Channel is not installed.');
            }
            if (!FeatureFlagService::enabled('email')) {
                throw new \RuntimeException('Email feature is disabled.');
            }

            foreach ($service->getMailboxes() as $mailbox) {
                if (empty($mailbox['id']) || empty($mailbox['inbound_enabled'])) {
                    continue;
                }
                $service->pollMailbox((int) $mailbox['id'], 25);
            }

            $service->processOutboundQueue(50);
            $health->finish($runId, 'SUCCESS', array());
        } catch (\Throwable $e) {
            $health->finish($runId, 'FAILED', array(), $e->getMessage());
            throw $e;
        }
    }

    protected function canSeeAdmin()
    {
        return $this->canCustomerSupport('admin.settings.view')
            || $this->canCustomerSupport('admin.health.view')
            || $this->canCustomerSupport('admin.audit.view')
            || $this->canCustomerSupport('notification.admin');
    }

    protected function visibleSections()
    {
        $all = array(
            'overview' => 'Overview',
            'portal' => 'Portal',
            'notifications' => 'Notification Delivery Audit',
            'workers' => 'Workers',
            'retention' => 'Data Retention',
            'audit' => 'Audit',
            'health' => 'System Health',
            'security' => 'Security'
        );

        $hasAdminShell = $this->canCustomerSupport('admin.settings.view')
            || $this->canCustomerSupport('admin.health.view')
            || $this->canCustomerSupport('admin.audit.view');
        if (!$hasAdminShell) {
            return array(
                'notifications' => 'Notification Delivery Audit'
            );
        }

        if (!$this->canCustomerSupport('admin.settings.view')) {
            unset($all['portal'], $all['retention']);
        }
        if (!$this->canCustomerSupport('admin.health.view')) {
            unset($all['workers'], $all['health'], $all['security']);
        }
        if (!$this->canCustomerSupport('admin.audit.view')) {
            unset($all['audit']);
        }
        if (!$this->canCustomerSupport('notification.admin')) {
            unset($all['notifications']);
        }

        return $all;
    }

    protected function requestedSection()
    {
        $section = trim((string) $this->request->getGet('section'));
        if ($section === '' || $section === 'home') {
            return 'home';
        }

        $visible = $this->visibleSections();
        if (!isset($visible[$section])) {
            return 'home';
        }

        return $section;
    }

    protected function notificationAuditFilters()
    {
        return array(
            'channel' => trim((string) $this->request->getGet('channel')),
            'status' => trim((string) $this->request->getGet('status')),
            'event' => trim((string) $this->request->getGet('event')),
            'recipient' => trim((string) $this->request->getGet('recipient')),
            'date_from' => trim((string) $this->request->getGet('date_from')),
            'date_to' => trim((string) $this->request->getGet('date_to')),
            'q' => trim((string) $this->request->getGet('q'))
        );
    }

    protected function postedGroup($group)
    {
        $map = array(
            'portal' => array('enabled', 'company_tickets', 'attachments', 'welcome'),
            'retention' => array('notification_deliveries_days', 'worker_runs_days', 'integration_requests_days', 'automation_runs_days', 'report_runs_days')
        );
        if (!isset($map[$group])) {
            throw new \InvalidArgumentException('Unknown settings group.');
        }

        $values = array();
        foreach ($map[$group] as $key) {
            $values[$key] = $this->request->getPost($key);
        }

        return $values;
    }

    protected function isDangerousToggle($group, array $values)
    {
        if ($group === 'portal' && isset($values['enabled']) && (string) $values['enabled'] === '0') {
            return true;
        }
        if ($group === 'features') {
            foreach (array('api', 'email', 'csat', 'kb') as $key) {
                if (isset($values[$key]) && (string) $values[$key] === '0') {
                    return true;
                }
            }
        }

        return false;
    }

    protected function sectionForGroup($group)
    {
        return $group === 'features' ? 'overview' : $group;
    }

    protected function actor()
    {
        $context = $this->authorizationService->getCurrentContext();
        return array(
            'factor_user_id' => isset($this->login_user->id) ? (string) $this->login_user->id : '',
            'person_id' => isset($context['person']['id']) ? (int) $context['person']['id'] : 0
        );
    }

    protected function isPost()
    {
        return strtolower((string) $this->request->getMethod()) === 'post';
    }

    /**
     * Bounded landing-page indicators. Does not run workers or full diagnostics.
     *
     * @return array
     */
    protected function dashboardSummary()
    {
        $workers = array('state' => 'Unknown', 'value' => 'Unknown', 'detail' => 'Worker status is unavailable.');
        try {
            $statuses = (new WorkerHealthService())->statuses();
            $total = count($statuses);
            $healthy = 0;
            if ($total > 0) {
                foreach ($statuses as $status) {
                    $state = isset($status['status']) ? (string) $status['status'] : '';
                    if ($state === 'Healthy') {
                        $healthy++;
                    }
                }
                $workers = array(
                    'state' => $healthy === $total ? 'ok' : 'warn',
                    'value' => $healthy . ' / ' . $total,
                    'detail' => $healthy === $total
                        ? 'All workers operational'
                        : ($total - $healthy) . ' need attention'
                );
            }
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support admin worker summary failed: ' . $e->getMessage());
        }

        $audit = array('state' => 'unknown', 'value' => 'Unknown', 'detail' => 'Audit history is unavailable.');
        if ($this->canCustomerSupport('admin.audit.view')) {
            try {
                $latest = (new SettingsService())->latestAudit();
                if (!$latest) {
                    $audit = array('state' => 'unknown', 'value' => 'None', 'detail' => 'No audit events yet');
                } else {
                    $when = isset($latest['changed_at']) ? strtotime((string) $latest['changed_at']) : false;
                    $group = isset($latest['setting_group']) ? (string) $latest['setting_group'] : '';
                    $key = isset($latest['setting_key']) ? (string) $latest['setting_key'] : '';
                    $audit = array(
                        'state' => 'info',
                        'value' => $when ? $this->relativeTime($when) : 'Unknown',
                        'detail' => trim($group . ($key !== '' ? ' · ' . $key : ''))
                    );
                    if ($audit['detail'] === '') {
                        $audit['detail'] = 'Configuration updated';
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'Customer Support admin audit summary failed: ' . $e->getMessage());
            }
        } else {
            $audit['detail'] = 'Audit visibility is not permitted for this role.';
        }

        $failed = array('state' => 'unknown', 'value' => 'Unknown', 'detail' => 'In the last 24 hours');
        if ($this->canCustomerSupport('notification.admin')) {
            try {
                $count = \Api\V1\customerSupport\AdminApiController::failedNotificationsSince(date('Y-m-d H:i:s', time() - 86400));
                if ($count === null) {
                    $failed['detail'] = 'Delivery history is unavailable.';
                } else {
                    $failed = array(
                        'state' => $count > 0 ? 'bad' : 'ok',
                        'value' => (string) $count,
                        'detail' => 'In the last 24 hours'
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', 'Customer Support admin notification summary failed: ' . $e->getMessage());
            }
        } else {
            $failed['detail'] = 'Notification audit is not permitted for this role.';
        }

        $portal = array('state' => 'unknown', 'value' => 'Unknown', 'detail' => 'Live portal health was not checked.');
        try {
            $settings = (new SettingsService())->group('portal');
            $enabled = isset($settings['enabled']) ? (string) $settings['enabled'] : '';
            if ($enabled === '1') {
                $portal['detail'] = 'Enabled. Live health was not checked.';
            } elseif ($enabled === '0') {
                $portal['state'] = 'off';
                $portal['value'] = 'Unavailable';
                $portal['detail'] = 'Portal is disabled in configuration.';
            } else {
                $portal['detail'] = 'Portal configuration was not found.';
            }
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support admin portal summary failed: ' . $e->getMessage());
        }

        return array(
            'workers' => $workers,
            'audit' => $audit,
            'failed' => $failed,
            'portal' => $portal
        );
    }


    /**
     * @param int $timestamp
     * @return string
     */
    protected function relativeTime($timestamp)
    {
        $seconds = time() - (int) $timestamp;
        if ($seconds < 60) {
            return 'Just now';
        }
        if ($seconds < 3600) {
            $minutes = (int) floor($seconds / 60);
            return $minutes . ' minute' . ($minutes === 1 ? '' : 's') . ' ago';
        }
        if ($seconds < 86400) {
            $hours = (int) floor($seconds / 3600);
            return $hours . ' hour' . ($hours === 1 ? '' : 's') . ' ago';
        }
        $days = (int) floor($seconds / 86400);
        return $days . ' day' . ($days === 1 ? '' : 's') . ' ago';
    }


    protected function deny()
    {
        return redirect()->to(site_url('customer-support/administration'))
            ->with('customer_support_error', 'Access denied.');
    }
}
