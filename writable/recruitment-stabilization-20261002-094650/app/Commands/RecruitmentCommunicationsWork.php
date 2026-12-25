<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Quarantined leftover CLI entrypoint.
 *
 * Product preference is Controller → Service → Outbox only.
 * Use POST hrms/admin/recruitment/communications/process-due with either:
 * - authenticated communications.manage session, or
 * - X-HRMS-Recruitment-Scheduler-Token matching env HRMS_RECRUITMENT_SCHEDULER_TOKEN
 *
 * This command intentionally does not deliver mail.
 */
class RecruitmentCommunicationsWork extends BaseCommand
{
    protected $group = 'HRMS Recruitment';
    protected $name = 'recruitment:communications';
    protected $description = 'QUARANTINED: use HTTP process-due instead of this CLI worker.';
    protected $usage = 'recruitment:communications (disabled — use HTTP process-due)';
    protected $options = array(
        '--brand' => 'Ignored. CLI delivery is quarantined.',
        '--limit' => 'Ignored. CLI delivery is quarantined.',
    );

    public function run(array $params)
    {
        CLI::error('recruitment:communications is quarantined.');
        CLI::write('Use HTTP POST /hrms/admin/recruitment/communications/process-due');
        CLI::write('Auth: logged-in communications.manage OR header X-HRMS-Recruitment-Scheduler-Token');
        CLI::write('Env:  HRMS_RECRUITMENT_SCHEDULER_TOKEN (required for token mode) + brand_id');
        return EXIT_ERROR;
    }
}
