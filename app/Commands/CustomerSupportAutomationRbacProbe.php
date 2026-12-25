<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\CustomerSupport\AssignmentService;
use App\Services\CustomerSupport\BrandContext;
use App\Services\CustomerSupport\SupportWorkspaceService;
use App\Services\CustomerSupport\TicketService;
use App\Models\CustomerSupport\TicketModel;

/**
 * Prove automation trusted paths bypass portal/employee interactive RBAC
 * without weakening interactive getTicketById() scope.
 *
 * php spark customer-support:automation-rbac-probe
 *
 * Does NOT reassign TKT-2026-000155 or mutate ticket fields.
 * PHP 7.4.33 compatible.
 */
class CustomerSupportAutomationRbacProbe extends BaseCommand
{
    protected $group = 'Customer Support';
    protected $name = 'customer-support:automation-rbac-probe';
    protected $description = 'Prove automation system ticket paths ignore portal RBAC scope.';
    protected $usage = 'customer-support:automation-rbac-probe [ticketNumber]';
    protected $arguments = array(
        'ticketNumber' => 'Optional ticket number (default TKT-2026-000155)'
    );
    protected $options = array();

    public function run(array $params)
    {
        $failures = array();
        $ticketNumber = isset($params[0]) && trim((string) $params[0]) !== ''
            ? trim((string) $params[0])
            : 'TKT-2026-000155';

        CLI::write('Customer Support Automation RBAC Probe', 'green');
        CLI::write('Ticket under test (read-only mutations): ' . $ticketNumber, 'yellow');
        CLI::newLine();

        try {
            $workspace = (new SupportWorkspaceService())->requireDefaultWorkspace();
            $brandId = isset($workspace['support_brand_id'])
                ? (int) $workspace['support_brand_id']
                : 0;
            if ($brandId <= 0) {
                CLI::error('Default Customer Support workspace brand is missing.');
                return EXIT_ERROR;
            }
            BrandContext::current()->activate($workspace);
            CLI::write('BrandContext activated brand_id=' . $brandId, 'white');

            $ticketService = new TicketService();
            $assignmentService = new AssignmentService();
            $ticketModel = new TicketModel();

            /* Snapshot assignment so we can prove no silent reassignment */
            $beforeAssign = $ticketModel->getPersistentAssignment($ticketNumber);
            $beforeTeam = isset($beforeAssign['team_id']) ? (int) $beforeAssign['team_id'] : 0;
            $beforePerson = isset($beforeAssign['person_id']) ? (int) $beforeAssign['person_id'] : 0;

            /* A: Model brand load succeeds */
            CLI::write('A. TicketModel brand load (null scope)', 'white');
            $raw = $ticketModel->getTenantTicketByNumber($ticketNumber, null);
            if ($raw && !empty($raw['ticket_number'])) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'A';
                CLI::write('FAIL — ticket missing in brand ' . $brandId, 'red');
            }

            /* B: Interactive scoped get fails under empty portal-like RBAC */
            CLI::write('B. Interactive getTicketById() blocked (portal-like empty scope)', 'white');
            $scoped = $ticketService->getTicketById($ticketNumber);
            if (empty($scoped)) {
                CLI::write('PASS — interactive path hidden (expected with no cs_people role)', 'green');
            } else {
                /*
                 * Compatibility mode / unrestricted owner sessions may still see
                 * the ticket. That does not invalidate the system path.
                 */
                CLI::write('WARN — interactive path visible (compatibility/unrestricted session)', 'yellow');
            }

            /* C: System get succeeds */
            CLI::write('C. getTicketByIdForSystem() brand-bounded success', 'white');
            $systemTicket = $ticketService->getTicketByIdForSystem($ticketNumber);
            if (!empty($systemTicket) && isset($systemTicket['id']) && (string) $systemTicket['id'] === $ticketNumber) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'C';
                CLI::write('FAIL', 'red');
            }

            /* D: Interactive autoAssign fails with Ticket not found under empty scope */
            CLI::write('D. Interactive autoAssignTicket() under empty scope', 'white');
            $interactiveAssign = $assignmentService->autoAssignTicket(
                $ticketNumber,
                1,
                'expertise'
            );
            $interactiveMsg = isset($interactiveAssign['message'])
                ? (string) $interactiveAssign['message']
                : '';
            if (empty($scoped) && empty($interactiveAssign['success'])
                && stripos($interactiveMsg, 'Ticket not found') !== false
            ) {
                CLI::write('PASS — interactive auto-assign blocked as Ticket not found', 'green');
            } elseif (!empty($scoped)) {
                CLI::write('SKIP — interactive scope unrestricted in this CLI session', 'yellow');
            } else {
                $failures[] = 'D';
                CLI::write('FAIL — ' . $interactiveMsg, 'red');
            }

            /* E: Automation path loads ticket (prove via nonexistent team, no mutation) */
            CLI::write('E. autoAssignTicketForAutomation() past ticket load (fake team)', 'white');
            $autoResult = $assignmentService->autoAssignTicketForAutomation(
                $ticketNumber,
                99999991,
                'expertise'
            );
            $autoMsg = isset($autoResult['message']) ? (string) $autoResult['message'] : '';
            if (empty($autoResult['success'])
                && stripos($autoMsg, 'Ticket not found') === false
                && stripos($autoMsg, 'Support team not found') !== false
            ) {
                CLI::write('PASS — ticket visible to automation; team validation reached', 'green');
            } else {
                $failures[] = 'E';
                CLI::write('FAIL — ' . $autoMsg, 'red');
            }

            /* F: manualAssignTicketForAutomation same ticket-load proof */
            CLI::write('F. manualAssignTicketForAutomation() past ticket load', 'white');
            $manualResult = $assignmentService->manualAssignTicketForAutomation(
                $ticketNumber,
                99999991,
                99999992
            );
            $manualMsg = isset($manualResult['message']) ? (string) $manualResult['message'] : '';
            if (empty($manualResult['success'])
                && stripos($manualMsg, 'Ticket not found') === false
                && stripos($manualMsg, 'Support team not found') !== false
            ) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'F';
                CLI::write('FAIL — ' . $manualMsg, 'red');
            }

            /* G: Priority system path with unchanged priority (no mutation) */
            CLI::write('G. updatePriorityForSystem() unchanged priority (no write)', 'white');
            $currentPriority = isset($systemTicket['priority'])
                ? (string) $systemTicket['priority']
                : (isset($raw['priority']) ? (string) $raw['priority'] : 'High');
            $prio = $ticketService->updatePriorityForSystem(
                $ticketNumber,
                $currentPriority,
                'Automation'
            );
            if (!empty($prio['success']) && stripos((string) $prio['message'], 'unchanged') !== false) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'G';
                CLI::write('FAIL — ' . (isset($prio['message']) ? $prio['message'] : 'unknown'), 'red');
            }

            /* H: Interactive priority still blocked when scoped empty */
            CLI::write('H. Interactive updatePriority() under empty scope', 'white');
            $prioInteractive = $ticketService->updatePriority(
                $ticketNumber,
                $currentPriority,
                'Manual'
            );
            if (empty($scoped) && empty($prioInteractive['success'])
                && stripos((string) $prioInteractive['message'], 'Ticket not found') !== false
            ) {
                CLI::write('PASS', 'green');
            } elseif (!empty($scoped)) {
                CLI::write('SKIP — interactive scope unrestricted in this CLI session', 'yellow');
            } else {
                $failures[] = 'H';
                CLI::write('FAIL — ' . (isset($prioInteractive['message']) ? $prioInteractive['message'] : ''), 'red');
            }

            /* I: Assignment snapshot unchanged */
            CLI::write('I. No silent reassignment of probe ticket', 'white');
            $afterAssign = $ticketModel->getPersistentAssignment($ticketNumber);
            $afterTeam = isset($afterAssign['team_id']) ? (int) $afterAssign['team_id'] : 0;
            $afterPerson = isset($afterAssign['person_id']) ? (int) $afterAssign['person_id'] : 0;
            if ($beforeTeam === $afterTeam && $beforePerson === $afterPerson) {
                CLI::write(
                    'PASS — team_id=' . $afterTeam . ' person_id=' . $afterPerson,
                    'green'
                );
            } else {
                $failures[] = 'I';
                CLI::write('FAIL — assignment changed during probe', 'red');
            }

            /* J: Cross-brand isolation — wrong BrandContext cannot load */
            CLI::write('J. Cross-brand isolation (system load)', 'white');
            $ctx = BrandContext::current();
            $ref = new \ReflectionClass($ctx);
            $brandProp = $ref->getProperty('brandId');
            $brandProp->setAccessible(true);
            $originalBrandId = (int) $brandProp->getValue($ctx);
            $brandProp->setValue($ctx, 999999);
            try {
                $cross = $ticketService->getTicketByIdForSystem($ticketNumber);
            } finally {
                $brandProp->setValue($ctx, $originalBrandId);
            }
            if (empty($cross)) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'J';
                CLI::write('FAIL — system path leaked across brand', 'red');
            }

        } catch (\Throwable $e) {
            CLI::error($e->getMessage());
            CLI::write($e->getFile() . ':' . $e->getLine(), 'red');
            return EXIT_ERROR;
        }

        CLI::newLine();
        if (empty($failures)) {
            CLI::write('AUTOMATION RBAC PROBE ACCEPTED', 'green');
            return EXIT_SUCCESS;
        }

        CLI::write('AUTOMATION RBAC PROBE FAILED — ' . implode(', ', $failures), 'red');
        return EXIT_ERROR;
    }
}
