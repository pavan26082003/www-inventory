<?php

namespace App\Services\CustomerSupport;

/**
 * Build 11 Customer Support email worker orchestration.
 *
 * Modes:
 *   - full           inbound poll + outbound queue
 *   - inbound-only   inbound poll only (does not drain outbound queue)
 *   - outbound-only  outbound queue only (no IMAP)
 *
 * PHP 7.4.33 compatible.
 */
class EmailWorkerService
{
    const MODE_FULL = 'full';
    const MODE_INBOUND_ONLY = 'inbound-only';
    const MODE_OUTBOUND_ONLY = 'outbound-only';

    /** @var SupportWorkspaceService */
    protected $workspaceService;

    /** @var EmailChannelService|null */
    protected $emailService;

    public function __construct(
        SupportWorkspaceService $workspaceService = null,
        EmailChannelService $emailService = null
    ) {
        $this->workspaceService = $workspaceService ?: new SupportWorkspaceService();
        $this->emailService = $emailService;
    }

    /**
     * Concurrent workers are allowed. Item-level claims (inbound UID,
     * provider message uniqueness, outbound Sending claim, automation event
     * claims) prevent duplicate side effects.
     *
     * @param array $options mode, dry_run, outbound_limit
     * @return array
     */
    public function run(array $options = array())
    {
        $mode = isset($options['mode']) ? (string) $options['mode'] : self::MODE_FULL;
        $dryRun = !empty($options['dry_run']);
        $outboundLimit = isset($options['outbound_limit']) ? (int) $options['outbound_limit'] : 100;
        if ($outboundLimit < 1) {
            $outboundLimit = 1;
        }
        if ($outboundLimit > 100) {
            $outboundLimit = 100;
        }

        if (!in_array($mode, array(self::MODE_FULL, self::MODE_INBOUND_ONLY, self::MODE_OUTBOUND_ONLY), true)) {
            throw new \InvalidArgumentException('Unsupported email worker mode: ' . $mode);
        }

        $result = array(
            'mode' => $mode,
            'dry_run' => $dryRun,
            'support_brand_id' => 0,
            'overlap_skipped' => false,
            'inbound_processed' => 0,
            'inbound_failed' => 0,
            'inbound_skipped' => false,
            'outbound_sent' => 0,
            'outbound_failed' => 0,
            'outbound_skipped' => false,
            'eligible_mailboxes' => 0,
            'queued_outbound' => 0,
            'mailbox_reports' => array(),
            'message' => ''
        );

        $health = new WorkerHealthService();
        $runId = 0;

        try {
            $runId = $health->start('email');
            $workspace = $this->resolveWorkspace();
            $result['workspace_id'] = isset($workspace['id']) ? (int) $workspace['id'] : 0;
            $result['support_brand_id'] = isset($workspace['support_brand_id'])
                ? (int) $workspace['support_brand_id']
                : 0;

            if (!FeatureFlagService::enabled('email')) {
                $result['message'] = 'Email feature disabled.';
                $health->finish($runId, 'SUCCESS', array(), $result['message']);
                return $result;
            }

            $service = $this->emailChannelService();
            if (!$service->isReady()) {
                $health->finish($runId, 'FAILED', array(), 'Email Channel migration is not installed.');
                throw new \RuntimeException('Build 11 Email Channel database migration is not installed.');
            }

            $runInbound = ($mode === self::MODE_FULL || $mode === self::MODE_INBOUND_ONLY);
            $runOutbound = ($mode === self::MODE_FULL || $mode === self::MODE_OUTBOUND_ONLY);

            if ($runInbound) {
                $inbound = $this->runInbound($service, $dryRun);
                $result['inbound_processed'] = (int) $inbound['processed'];
                $result['inbound_failed'] = (int) $inbound['failed'];
                $result['eligible_mailboxes'] = (int) $inbound['eligible_mailboxes'];
                $result['mailbox_reports'] = isset($inbound['mailbox_reports']) && is_array($inbound['mailbox_reports'])
                    ? $inbound['mailbox_reports']
                    : array();
            } else {
                $result['inbound_skipped'] = true;
            }

            if ($runOutbound) {
                $sent = 0;
                $failedOutbound = 0;
                $queued = 0;
                foreach ($this->workspaceService->listEligibleWorkerWorkspaces() as $workspace) {
                    $brandId = isset($workspace['id']) ? (int) $workspace['id'] : 0;
                    if ($brandId <= 0) {
                        continue;
                    }
                    BrandContext::current()->activate($workspace);
                    $outbound = $this->runOutbound($service, $dryRun, $outboundLimit);
                    $sent += (int) $outbound['sent'];
                    $failedOutbound += (int) $outbound['failed'];
                    $queued += (int) $outbound['queued'];
                }
                $result['outbound_sent'] = $sent;
                $result['outbound_failed'] = $failedOutbound;
                $result['queued_outbound'] = $queued;
            } else {
                $result['outbound_skipped'] = true;
            }

            $failed = (int) $result['inbound_failed'] + (int) $result['outbound_failed'];
            $processed = (int) $result['inbound_processed'] + (int) $result['outbound_sent'];
            $health->finish(
                $runId,
                $failed > 0 ? 'WARNING' : 'SUCCESS',
                array(
                    'processed' => $processed,
                    'success' => $processed,
                    'failed' => $failed
                ),
                $dryRun ? 'Dry-run completed.' : ''
            );

            return $result;
        } catch (\Throwable $e) {
            if ($runId > 0) {
                $health->finish($runId, 'FAILED', array(), $e->getMessage());
            }
            throw $e;
        }
    }

    /**
     * @param EmailChannelService $service
     * @param bool $dryRun
     * @return array
     */
    protected function runInbound(EmailChannelService $service, $dryRun)
    {
        /*
         * CLI/background discovery is system-wide over eligible mailboxes.
         * Do not rely on a browser BrandContext for mailbox listing.
         */
        $eligible = $service->getEligibleInboundMailboxesForWorker();
        $allowedBrands = array();
        foreach ($this->workspaceService->listEligibleWorkerWorkspaces() as $workspace) {
            $brandId = isset($workspace['id']) ? (int) $workspace['id'] : 0;
            if ($brandId > 0) {
                $allowedBrands[$brandId] = true;
            }
        }
        $scoped = array();
        foreach ($eligible as $mailbox) {
            $brandId = isset($mailbox['workspace_id']) ? (int) $mailbox['workspace_id'] : (isset($mailbox['support_brand_id']) ? (int) $mailbox['support_brand_id'] : 0);
            if ($brandId > 0 && isset($allowedBrands[$brandId])) {
                $scoped[] = $mailbox;
            }
        }
        $eligible = $scoped;
        $reports = array();

        if ($dryRun) {
            foreach ($eligible as $mailbox) {
                $reports[] = array(
                    'mailbox_id' => (int) $mailbox['id'],
                    'support_brand_id' => (int) (isset($mailbox['workspace_id']) ? $mailbox['workspace_id'] : (isset($mailbox['support_brand_id']) ? $mailbox['support_brand_id'] : 0)),
                    'email' => isset($mailbox['email_address']) ? (string) $mailbox['email_address'] : '',
                    'pending' => null,
                    'processed' => 0,
                    'duplicates' => 0,
                    'failed' => 0,
                    'error' => '',
                    'dry_run' => true
                );
            }

            return array(
                'processed' => 0,
                'failed' => 0,
                'eligible_mailboxes' => count($eligible),
                'mailbox_reports' => $reports
            );
        }

        $processed = 0;
        $failed = 0;

        foreach ($eligible as $mailbox) {
            $mailboxId = (int) $mailbox['id'];
            $brandId = (int) (isset($mailbox['workspace_id']) ? $mailbox['workspace_id'] : (isset($mailbox['support_brand_id']) ? $mailbox['support_brand_id'] : 0));
            $email = isset($mailbox['email_address']) ? (string) $mailbox['email_address'] : '';
            $report = array(
                'mailbox_id' => $mailboxId,
                'support_brand_id' => $brandId,
                'email' => $email,
                'pending' => 0,
                'processed' => 0,
                'duplicates' => 0,
                'failed' => 0,
                'error' => '',
                'dry_run' => false
            );

            try {
                if ($brandId <= 0) {
                    throw new \RuntimeException('Mailbox is missing brand_id.');
                }

                BrandContext::current()->activateWorkspaceId($brandId);
                $result = $service->pollMailbox($mailboxId, 50);

                $report['pending'] = isset($result['pending_found']) ? (int) $result['pending_found'] : 0;
                $report['processed'] = isset($result['processed']) ? (int) $result['processed'] : 0;
                $report['duplicates'] = isset($result['duplicates']) ? (int) $result['duplicates'] : 0;
                $report['failed'] = isset($result['failed']) ? (int) $result['failed'] : 0;

                $processed += (int) $report['processed'];
                $failed += (int) $report['failed'];
            } catch (\Throwable $e) {
                $failed++;
                $report['failed'] = 1;
                $report['error'] = $this->sanitizeWorkerError($e->getMessage());
                log_message(
                    'error',
                    'Customer Support Email Worker Inbound Error ['
                    . ($email !== '' ? $email : $mailboxId)
                    . ']: ' . $e->getMessage()
                );
            }

            $reports[] = $report;
        }

        return array(
            'processed' => $processed,
            'failed' => $failed,
            'eligible_mailboxes' => count($eligible),
            'mailbox_reports' => $reports
        );
    }

    /**
     * @param string $message
     * @return string
     */
    protected function sanitizeWorkerError($message)
    {
        $message = trim((string) $message);
        $message = preg_replace('/(?i)(password|passwd|pwd|secret|token|credential)\s*[:=]\s*\S+/', '$1=[redacted]', $message);
        $message = preg_replace('/\s+/', ' ', $message);
        if (strlen($message) > 180) {
            $message = substr($message, 0, 177) . '...';
        }
        return $message !== '' ? $message : 'Mailbox polling failed.';
    }

    /**
     * @param array $mailbox
     * @return bool
     */
    protected function isMailboxEligibleForInbound(array $mailbox)
    {
        if (empty($mailbox['id'])) {
            return false;
        }
        if (empty($mailbox['inbound_enabled'])) {
            return false;
        }
        if (isset($mailbox['status']) && $mailbox['status'] !== 'Active') {
            return false;
        }
        if (empty($mailbox['baseline_initialized'])) {
            return false;
        }

        return true;
    }

    /**
     * @param EmailChannelService $service
     * @param bool $dryRun
     * @param int $limit
     * @return array
     */
    protected function runOutbound(EmailChannelService $service, $dryRun, $limit)
    {
        $queued = 0;
        try {
            $pending = $service->getPendingOutboundForWorker($limit);
            $queued = is_array($pending) ? count($pending) : 0;
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Email Worker outbound count error: ' . $e->getMessage());
            $queued = 0;
        }

        if ($dryRun) {
            return array(
                'sent' => 0,
                'failed' => 0,
                'queued' => $queued
            );
        }

        $result = $service->processOutboundQueue($limit);

        return array(
            'sent' => isset($result['sent']) ? (int) $result['sent'] : 0,
            'failed' => isset($result['failed']) ? (int) $result['failed'] : 0,
            'queued' => $queued
        );
    }

    /**
     * @return array
     */
    public function resolveWorkspace()
    {
        $workspace = $this->workspaceService->requireDefaultWorkspace();
        $brandId = isset($workspace['id']) ? (int) $workspace['id'] : 0;

        if ($brandId <= 0) {
            throw new \RuntimeException('The default Customer Support workspace is incomplete.');
        }

        BrandContext::current()->activate($workspace);

        $tenantId = isset($workspace['tenant_id']) ? (int) $workspace['tenant_id'] : 0;
        if ($tenantId > 0) {
            $context = new TenantContext();
            $context->resolveSupportWorkspace($tenantId, $brandId);
        }

        return array(
            'workspace_id' => $brandId,
            'support_brand_id' => $brandId
        );
    }

    /**
     * @return EmailChannelService
     */
    protected function emailChannelService()
    {
        if ($this->emailService instanceof EmailChannelService) {
            return $this->emailService;
        }

        $this->emailService = new EmailChannelService();
        return $this->emailService;
    }
}
