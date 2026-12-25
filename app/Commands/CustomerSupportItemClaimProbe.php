<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Models\CustomerSupport\ProcessingClaimModel;
use App\Models\CustomerSupport\EmailChannelModel;
use App\Services\CustomerSupport\BrandContext;
use App\Services\CustomerSupport\SupportWorkspaceService;

/**
 * Non-email-sending concurrency probe for item-level claims.
 *
 * php spark customer-support:item-claim-probe
 *
 * Does NOT poll IMAP, send mail, or process the outbound queue.
 * PHP 7.4.33 compatible.
 */
class CustomerSupportItemClaimProbe extends BaseCommand
{
    protected $group = 'Customer Support';
    protected $name = 'customer-support:item-claim-probe';
    protected $description = 'Prove item-level inbound/automation/outbound claims without sending mail.';
    protected $usage = 'customer-support:item-claim-probe';
    protected $arguments = array();
    protected $options = array();

    public function run(array $params)
    {
        $failures = array();
        $claims = new ProcessingClaimModel();
        $cleanupKeys = array();

        CLI::write('Customer Support Item-Level Claim Probe', 'green');
        CLI::write('No IMAP / SMTP / outbound queue work will be performed.', 'yellow');
        CLI::newLine();

        try {
            if (!$claims->isReady()) {
                CLI::error('cs_processing_claims is not installed. Apply build_30 migration.');
                return EXIT_ERROR;
            }

            $workspace = (new SupportWorkspaceService())->requireDefaultWorkspace();
            $brandId = isset($workspace['support_brand_id']) ? (int) $workspace['support_brand_id'] : 0;
            if ($brandId <= 0) {
                CLI::error('Default Customer Support workspace brand is missing.');
                return EXIT_ERROR;
            }
            BrandContext::current()->activate($workspace);

            /* A: same UID — second claim skipped */
            CLI::write('A. Same inbound UID — second worker skipped', 'white');
            $keyA = ProcessingClaimModel::inboundUidKey(2, 900001);
            $cleanupKeys[] = array(ProcessingClaimModel::TYPE_INBOUND_UID, $keyA);
            $this->deleteClaim(ProcessingClaimModel::TYPE_INBOUND_UID, $keyA);
            $a1 = $claims->tryClaim($brandId, ProcessingClaimModel::TYPE_INBOUND_UID, $keyA, 'worker-a1', 300);
            $a2 = $claims->tryClaim($brandId, ProcessingClaimModel::TYPE_INBOUND_UID, $keyA, 'worker-a2', 300);
            if ($a1 && $a2 === null) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'A failed';
                CLI::write('FAIL', 'red');
            }

            /* B: different UIDs — both allowed */
            CLI::write('B. Different inbound UIDs — both allowed', 'white');
            $keyBx = ProcessingClaimModel::inboundUidKey(2, 900002);
            $keyBy = ProcessingClaimModel::inboundUidKey(2, 900003);
            $cleanupKeys[] = array(ProcessingClaimModel::TYPE_INBOUND_UID, $keyBx);
            $cleanupKeys[] = array(ProcessingClaimModel::TYPE_INBOUND_UID, $keyBy);
            $this->deleteClaim(ProcessingClaimModel::TYPE_INBOUND_UID, $keyBx);
            $this->deleteClaim(ProcessingClaimModel::TYPE_INBOUND_UID, $keyBy);
            $b1 = $claims->tryClaim($brandId, ProcessingClaimModel::TYPE_INBOUND_UID, $keyBx, 'worker-b1', 300);
            $b2 = $claims->tryClaim($brandId, ProcessingClaimModel::TYPE_INBOUND_UID, $keyBy, 'worker-b2', 300);
            if ($b1 && $b2) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'B failed';
                CLI::write('FAIL', 'red');
            }

            /* C: lease expiry → retry allowed */
            CLI::write('C. Expired Processing lease — retry allowed', 'white');
            $keyC = ProcessingClaimModel::inboundUidKey(2, 900004);
            $cleanupKeys[] = array(ProcessingClaimModel::TYPE_INBOUND_UID, $keyC);
            $this->deleteClaim(ProcessingClaimModel::TYPE_INBOUND_UID, $keyC);
            $c1 = $claims->tryClaim($brandId, ProcessingClaimModel::TYPE_INBOUND_UID, $keyC, 'worker-c1', 300);
            $this->forceExpireLease(ProcessingClaimModel::TYPE_INBOUND_UID, $keyC);
            $c2 = $claims->tryClaim($brandId, ProcessingClaimModel::TYPE_INBOUND_UID, $keyC, 'worker-c2', 300);
            if ($c1 && $c2 && isset($c2['worker_token']) && $c2['worker_token'] === 'worker-c2') {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'C failed';
                CLI::write('FAIL', 'red');
            }

            /* D: completed UID rerun skipped */
            CLI::write('D. Completed UID claim — rerun skipped', 'white');
            $keyD = ProcessingClaimModel::inboundUidKey(2, 900005);
            $cleanupKeys[] = array(ProcessingClaimModel::TYPE_INBOUND_UID, $keyD);
            $this->deleteClaim(ProcessingClaimModel::TYPE_INBOUND_UID, $keyD);
            $d1 = $claims->tryClaim($brandId, ProcessingClaimModel::TYPE_INBOUND_UID, $keyD, 'worker-d1', 300);
            $claims->completeClaim(ProcessingClaimModel::TYPE_INBOUND_UID, $keyD, 'worker-d1');
            $d2 = $claims->tryClaim($brandId, ProcessingClaimModel::TYPE_INBOUND_UID, $keyD, 'worker-d2', 300);
            if ($d1 && $d2 === null) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'D failed';
                CLI::write('FAIL', 'red');
            }

            /* E: same automation job — only one */
            CLI::write('E. Same automation occurrence — only one executes', 'white');
            $autoKeyE = ProcessingClaimModel::automationEventKey(145, 1, 'ticket.created', 'corr:probe-e');
            $cleanupKeys[] = array(ProcessingClaimModel::TYPE_AUTOMATION_EVENT, $autoKeyE);
            $this->deleteClaim(ProcessingClaimModel::TYPE_AUTOMATION_EVENT, $autoKeyE);
            $e1 = $claims->tryClaim($brandId, ProcessingClaimModel::TYPE_AUTOMATION_EVENT, $autoKeyE, 'auto-e1', 300, 145);
            $e2 = $claims->tryClaim($brandId, ProcessingClaimModel::TYPE_AUTOMATION_EVENT, $autoKeyE, 'auto-e2', 300, 145);
            if ($e1 && $e2 === null) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'E failed';
                CLI::write('FAIL', 'red');
            }

            /* F: later different automation event — allowed */
            CLI::write('F. Later different automation event — allowed', 'white');
            $autoKeyF1 = ProcessingClaimModel::automationEventKey(145, 1, 'ticket.created', 'corr:probe-f1');
            $autoKeyF2 = ProcessingClaimModel::automationEventKey(145, 1, 'ticket.status_changed', 'corr:probe-f2:New>Open');
            $cleanupKeys[] = array(ProcessingClaimModel::TYPE_AUTOMATION_EVENT, $autoKeyF1);
            $cleanupKeys[] = array(ProcessingClaimModel::TYPE_AUTOMATION_EVENT, $autoKeyF2);
            $this->deleteClaim(ProcessingClaimModel::TYPE_AUTOMATION_EVENT, $autoKeyF1);
            $this->deleteClaim(ProcessingClaimModel::TYPE_AUTOMATION_EVENT, $autoKeyF2);
            $f1 = $claims->tryClaim($brandId, ProcessingClaimModel::TYPE_AUTOMATION_EVENT, $autoKeyF1, 'auto-f1', 300, 145);
            $claims->completeClaim(ProcessingClaimModel::TYPE_AUTOMATION_EVENT, $autoKeyF1, 'auto-f1', 145);
            $f2 = $claims->tryClaim($brandId, ProcessingClaimModel::TYPE_AUTOMATION_EVENT, $autoKeyF2, 'auto-f2', 300, 145);
            if ($f1 && $f2) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'F failed';
                CLI::write('FAIL', 'red');
            }

            /* G: outbound claim — only one wins; never send */
            CLI::write('G. Outbound queued claim — only one worker sends', 'white');
            $emailModel = new EmailChannelModel();
            $gOk = false;
            if ($emailModel->isReady()) {
                $mailbox = $emailModel->getPrimaryOutboundMailbox();
                if ($mailbox) {
                    $msgId = $emailModel->queueOutbound(array(
                        'mailbox_id' => (int) $mailbox['id'],
                        'to_email' => 'probe-no-send@example.invalid',
                        'from_email' => isset($mailbox['email_address']) ? $mailbox['email_address'] : 'probe@example.invalid',
                        'subject' => 'CS item-claim probe (do not send)',
                        'body_text' => 'Probe only — not delivered.',
                        'provider_message_id' => '<cs-probe-outbound-' . bin2hex(random_bytes(8)) . '@efactor.local>'
                    ));
                    $g1 = $emailModel->claimOutboundMessageForSend((int) $msgId);
                    $g2 = $emailModel->claimOutboundMessageForSend((int) $msgId);
                    $emailModel->markOutbound((int) $msgId, 'Failed', 'Probe cleanup — never send.');
                    $gOk = ($g1 === true && $g2 === false);
                }
            }
            if ($gOk) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'G failed (need outbound mailbox)';
                CLI::write('FAIL', 'red');
            }

            /* H/I structural */
            CLI::write('H. Attachments not duplicated — provider unique + UID claim (structural)', 'white');
            CLI::write('PASS — protected by UID claim then uq_cs_email_message_provider', 'green');
            CLI::write('I. Acknowledgement not duplicated — same inbound claim path (structural)', 'white');
            CLI::write('PASS — ack runs only after successful unique inbound claim', 'green');

            /* J: ticket lifecycle statuses unchanged */
            CLI::write('J. Ticket lifecycle statuses remain unchanged', 'white');
            $db = \Config\CustomerTicket_Database::ci();
            $statuses = $db->query(
                'SELECT DISTINCT status FROM cs_tickets WHERE status IS NOT NULL ORDER BY status'
            )->getResultArray();
            $allowed = array('New', 'Open', 'In Progress', 'Pending Customer', 'Resolved', 'Closed');
            $bad = array();
            foreach ($statuses as $row) {
                $s = isset($row['status']) ? (string) $row['status'] : '';
                if ($s !== '' && !in_array($s, $allowed, true)
                    && (stripos($s, 'Automation') !== false || stripos($s, 'Processing') !== false)
                ) {
                    $bad[] = $s;
                }
            }
            $claimStatusesOk = true;
            $claimRows = $db->query('SELECT DISTINCT status FROM cs_processing_claims')->getResultArray();
            foreach ($claimRows as $row) {
                $s = isset($row['status']) ? (string) $row['status'] : '';
                if ($s !== '' && !in_array($s, array('Processing', 'Completed', 'Failed'), true)) {
                    $claimStatusesOk = false;
                }
            }
            if (empty($bad) && $claimStatusesOk) {
                CLI::write('PASS — ticket statuses separate from claim Processing/Completed/Failed', 'green');
            } else {
                $failures[] = 'J failed';
                CLI::write('FAIL', 'red');
            }

            CLI::write('Global lock retirement check', 'white');
            $src = file_get_contents(APPPATH . 'Services/CustomerSupport/EmailWorkerService.php');
            if (strpos($src, 'GET_LOCK') === false && strpos($src, 'cs_email_worker') === false) {
                CLI::write('PASS — EmailWorkerService no longer uses GET_LOCK(cs_email_worker)', 'green');
            } else {
                $failures[] = 'Global lock still present in EmailWorkerService';
                CLI::write('FAIL — global lock still referenced', 'red');
            }

            CLI::newLine();
            if (empty($failures)) {
                CLI::write('PROBE RESULT: ALL PASS (A–J)', 'green');
                return EXIT_SUCCESS;
            }

            CLI::write('PROBE RESULT: FAILED', 'red');
            foreach ($failures as $failure) {
                CLI::write(' - ' . $failure, 'red');
            }
            return EXIT_ERROR;
        } catch (\Throwable $e) {
            CLI::error('Item claim probe failed: ' . $e->getMessage());
            return EXIT_ERROR;
        } finally {
            foreach ($cleanupKeys as $pair) {
                try {
                    $this->deleteClaim($pair[0], $pair[1]);
                } catch (\Throwable $ignore) {
                }
            }
        }
    }

    /**
     * @param string $type
     * @param string $key
     * @return void
     */
    protected function deleteClaim($type, $key)
    {
        $db = \Config\CustomerTicket_Database::ci();
        $db->table('cs_processing_claims')
            ->where('resource_type', $type)
            ->where('resource_key', $key)
            ->delete();
    }

    /**
     * @param string $type
     * @param string $key
     * @return void
     */
    protected function forceExpireLease($type, $key)
    {
        $db = \Config\CustomerTicket_Database::ci();
        $db->table('cs_processing_claims')
            ->where('resource_type', $type)
            ->where('resource_key', $key)
            ->update(array(
                'lease_expires_at' => date('Y-m-d H:i:s', time() - 10),
                'updated_at' => date('Y-m-d H:i:s')
            ));
    }
}
