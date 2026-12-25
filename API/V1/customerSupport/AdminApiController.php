<?php

namespace Api\V1\customerSupport;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class AdminApiController extends AdminController
{
    /**
     * @param string $since
     * @return int|null
     */
    public static function failedNotificationsSince($since)
    {
        return (new \App\Services\CustomerSupport\NotificationService())->countFailedSince($since);
    }

    public function save()
    {
        if (!$this->canCustomerSupport('admin.settings.manage') || !$this->isPost()) {
            return $this->deny();
        }

        $this->requireCustomerSupportBrandId();
        $group = trim((string) $this->request->getPost('setting_group'));
        $ownedBySettings = array(
            'general' => 'customer-support/settings',
            'tickets' => 'customer-support/settings/tickets',
            'features' => 'customer-support/settings/features',
            'workers' => 'customer-support/settings/workers'
        );
        if (isset($ownedBySettings[$group])) {
            return redirect()->to(site_url($ownedBySettings[$group]))
                ->with('customer_support_error', 'Change this configuration in Settings.');
        }
        $confirm = (string) $this->request->getPost('confirm_dangerous');

        try {
            $values = $this->postedGroup($group);
            if (in_array($group, array('features', 'portal'), true) && $confirm !== '1') {
                if ($this->isDangerousToggle($group, $values)) {
                    throw new \InvalidArgumentException('Confirm this change before disabling a platform feature.');
                }
            }

            (new SettingsService())->saveGroup($group, $values, $this->actor());
            return redirect()->to(site_url('customer-support/administration?section=' . $this->sectionForGroup($group)))
                ->with('customer_support_success', ucfirst($group) . ' settings updated.');
        } catch (\InvalidArgumentException $e) {
            return redirect()->to(site_url('customer-support/administration?section=' . $this->sectionForGroup($group)))
                ->with('customer_support_error', $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support admin save failed: ' . $e->getMessage());
            return redirect()->to(site_url('customer-support/administration?section=' . $this->sectionForGroup($group)))
                ->with('customer_support_error', 'The settings could not be saved.');
        }
    }

    public function runWorker()
    {
        if (!$this->canCustomerSupport('admin.maintenance') || !$this->isPost()) {
            return $this->deny();
        }

        $this->requireCustomerSupportBrandId();
        $key = trim((string) $this->request->getPost('worker_key'));
        $lock = 'cs_admin_worker_' . $key;
        if (session()->get($lock) && (time() - (int) session()->get($lock)) < 15) {
            return redirect()->to(site_url('customer-support/administration?section=workers'))
                ->with('customer_support_error', 'That worker was just started. Wait a moment before running it again.');
        }
        session()->set($lock, time());

        try {
            if ($key === 'sla') {
                (new SlaWorkerService())->run(array());
            } elseif ($key === 'automation') {
                (new AutomationService())->processTimeRules(50);
            } elseif ($key === 'csat') {
                (new CsatWorkerService())->run(array());
            } elseif ($key === 'email') {
                $this->runEmailWorker();
            } elseif ($key === 'maintenance') {
                (new RetentionService())->purge();
            } else {
                throw new \InvalidArgumentException('Unknown worker.');
            }

            return redirect()->to(site_url('customer-support/administration?section=workers'))
                ->with('customer_support_success', 'Worker completed using the existing service.');
        } catch (\InvalidArgumentException $e) {
            return redirect()->to(site_url('customer-support/administration?section=workers'))
                ->with('customer_support_error', $e->getMessage());
        } catch (\RuntimeException $e) {
            return redirect()->to(site_url('customer-support/administration?section=workers'))
                ->with('customer_support_error', $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support admin worker failed: ' . $e->getMessage());
            return redirect()->to(site_url('customer-support/administration?section=workers'))
                ->with('customer_support_error', 'The worker could not be started.');
        }
    }

    public function sendTestEmail()
    {
        if (!$this->canCustomerSupport('admin.maintenance') || !$this->isPost()) {
            return $this->deny();
        }

        $this->requireCustomerSupportBrandId();

        try {
            $service = new EmailChannelService();
            $mailbox = $service->getMailboxes();
            $mailboxId = !empty($mailbox[0]['id']) ? (int) $mailbox[0]['id'] : 0;
            $service->sendTestEmail(
                $mailboxId,
                (string) $this->request->getPost('to_email'),
                'Customer Support admin test'
            );
            return redirect()->to(site_url('customer-support/administration?section=email'))
                ->with('customer_support_success', 'Test email was sent through the existing Email Channel service.');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/administration?section=email'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function retentionPreview()
    {
        if (!$this->canCustomerSupport('admin.retention.manage') || !$this->isPost()) {
            return $this->deny();
        }

        $this->requireCustomerSupportBrandId();
        $preview = (new RetentionService())->preview();
        session()->setFlashdata('cs_retention_preview', $preview);

        return redirect()->to(site_url('customer-support/administration?section=retention'))
            ->with('customer_support_success', 'Dry-run complete. No rows were deleted.');
    }

    public function retentionRun()
    {
        if (!$this->canCustomerSupport('admin.retention.manage') || !$this->isPost()) {
            return $this->deny();
        }

        $this->requireCustomerSupportBrandId();
        if ((string) $this->request->getPost('confirm_dangerous') !== '1') {
            return redirect()->to(site_url('customer-support/administration?section=retention'))
                ->with('customer_support_error', 'Confirm retention cleanup before deleting logs.');
        }

        $result = (new RetentionService())->purge();
        return redirect()->to(site_url('customer-support/administration?section=retention'))
            ->with('customer_support_success', 'Retention removed ' . (int) $result['total'] . ' approved log rows. Tickets were not touched.');
    }
}
