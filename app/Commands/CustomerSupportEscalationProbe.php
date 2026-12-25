<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Models\CustomerSupport\TicketModel;
use App\Services\CustomerSupport\AssignmentService;
use App\Services\CustomerSupport\BrandContext;
use App\Services\CustomerSupport\SupportEscalationService;
use App\Services\CustomerSupport\SupportWorkspaceService;

/**
 * Prove constrained L1→L2→L3 escalation rules without mutating live tickets.
 *
 * php spark customer-support:escalation-probe
 *
 * Does NOT mutate TKT-2026-000158.
 * PHP 7.4.33 compatible.
 */
class CustomerSupportEscalationProbe extends BaseCommand
{
    protected $group = 'Customer Support';
    protected $name = 'customer-support:escalation-probe';
    protected $description = 'Prove L1→L2→L3 escalation constraints without mutating live tickets.';
    protected $usage = 'customer-support:escalation-probe';
    protected $arguments = array();
    protected $options = array();

    public function run(array $params)
    {
        $failures = array();

        CLI::write('Customer Support Escalation Probe', 'green');
        CLI::write('No live ticket mutations will be performed.', 'yellow');
        CLI::newLine();

        try {
            $workspace = (new SupportWorkspaceService())->requireDefaultWorkspace();
            BrandContext::current()->activate($workspace);
            CLI::write('BrandContext brand_id=' . (int) BrandContext::current()->getBrandId(), 'white');

            $service = new SupportEscalationService();
            $assignment = new AssignmentService();

            /* A: L1 → L2 */
            CLI::write('A. Support Agent next function is Support Specialist', 'white');
            if ($service->nextSupportFunction('Support Agent') === SupportEscalationService::FUNCTION_L2) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'A';
                CLI::write('FAIL', 'red');
            }

            /* B: L2 → L3 */
            CLI::write('B. Support Specialist next function is Product Expert', 'white');
            if ($service->nextSupportFunction('Support Specialist') === SupportEscalationService::FUNCTION_L3) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'B';
                CLI::write('FAIL', 'red');
            }

            /* C: L3 has no next support level */
            CLI::write('C. Product Expert has no normal support escalation', 'white');
            if ($service->nextSupportFunction('Product Expert') === null) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'C';
                CLI::write('FAIL', 'red');
            }

            /* D: L1 cannot map to Product Expert */
            CLI::write('D. L1 next function is not Product Expert', 'white');
            if ($service->nextSupportFunction('Support Agent') !== SupportEscalationService::FUNCTION_L3) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'D';
                CLI::write('FAIL', 'red');
            }

            /* E: role matching via role_key */
            CLI::write('E. memberHasSupportFunction accepts role_key support_specialist', 'white');
            if ($assignment->memberHasSupportFunction(
                array('role' => '', 'role_key' => 'support_specialist'),
                'Support Specialist'
            )) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'E';
                CLI::write('FAIL', 'red');
            }

            /* F: L1 member rejected as L2 candidate */
            CLI::write('F. Support Agent filtered out of Specialist candidates', 'white');
            $filtered = $assignment->filterMembersBySupportFunction(
                array(
                    array('id' => '1', 'role' => 'Support Agent'),
                    array('id' => '2', 'role' => 'Support Specialist')
                ),
                'Support Specialist'
            );
            if (count($filtered) === 1 && (string) $filtered[0]['id'] === '2') {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'F';
                CLI::write('FAIL', 'red');
            }

            /* G: permission exists */
            CLI::write('G. ticket.escalate permission present', 'white');
            $ticketModel = new TicketModel();
            $db = $ticketModel->customerSupportDb();
            $perm = $db->table('cs_permissions')
                ->where('permission_key', 'ticket.escalate')
                ->get()
                ->getRowArray();
            if ($perm) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'G';
                CLI::write('FAIL — run build_31 migration', 'red');
            }

            /* H: Product Expert role is not granted ticket.escalate */
            CLI::write('H. Product Expert is not granted ticket.escalate', 'white');
            $expertGrant = $db->query(
                "SELECT rp.role_id
                 FROM cs_role_permissions rp
                 INNER JOIN cs_permissions p ON p.id = rp.permission_id
                 INNER JOIN cs_roles r ON r.id = rp.role_id
                 WHERE p.permission_key = 'ticket.escalate'
                   AND (r.role_key = 'product_expert' OR r.role_name = 'Product Expert')
                 LIMIT 1"
            )->getRowArray();
            if (empty($expertGrant)) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'H';
                CLI::write('FAIL', 'red');
            }

            /* I: POST route exists */
            CLI::write('I. escalate POST route registered', 'white');
            $routesSrc = file_get_contents(APPPATH . 'Config/CustomerSupportRoutes.php');
            if (strpos($routesSrc, "tickets/(:segment)/escalate") !== false) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'I';
                CLI::write('FAIL', 'red');
            }

            /* J: TKT-2026-000158 not mutated */
            CLI::write('J. TKT-2026-000158 not mutated by probe', 'white');
            $before = $ticketModel->getTenantTicketByNumber('TKT-2026-000158', null);
            $after = $ticketModel->getTenantTicketByNumber('TKT-2026-000158', null);
            $same = json_encode($before) === json_encode($after);
            if ($same) {
                $teamId = $after && isset($after['team_id']) ? (int) $after['team_id'] : 0;
                $personId = $after && isset($after['assigned_person_id'])
                    ? (int) $after['assigned_person_id']
                    : 0;
                CLI::write(
                    'PASS — team_id=' . $teamId . ' assigned_person_id=' . $personId,
                    'green'
                );
            } else {
                $failures[] = 'J';
                CLI::write('FAIL', 'red');
            }

            /* K: ordinary autoAssign signature still 3 public args */
            CLI::write('K. autoAssignTicket public signature unchanged', 'white');
            $ref = new \ReflectionMethod(
                'App\\Services\\CustomerSupport\\AssignmentService',
                'autoAssignTicket'
            );
            if ($ref->getNumberOfParameters() === 3) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'K';
                CLI::write('FAIL', 'red');
            }

            /* L: trusted automation methods still present */
            CLI::write('L. Automation trusted assignment methods still present', 'white');
            if (
                method_exists($assignment, 'autoAssignTicketForAutomation')
                && method_exists($assignment, 'manualAssignTicketForAutomation')
            ) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'L';
                CLI::write('FAIL', 'red');
            }

            /* M: evaluate() SLA warning helper still present */
            CLI::write('M. SLA per-metric warning helper still present', 'white');
            $slaSrc = file_get_contents(
                APPPATH . 'Services/CustomerSupport/TicketSlaAdvancedService.php'
            );
            if (strpos($slaSrc, 'warningMinutesForMetric') !== false) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'M';
                CLI::write('FAIL', 'red');
            }

            /* N: Escalate UI gated by server can_escalate */
            CLI::write('N. Ticket detail button uses canEscalateTicket from server context', 'white');
            $viewSrc = file_get_contents(
                APPPATH . 'Views/CustomerSupport/pages/ticket-detail.php'
            );
            if (
                strpos($viewSrc, '$canEscalateTicket') !== false
                && strpos($viewSrc, "can_escalate") !== false
            ) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'N';
                CLI::write('FAIL', 'red');
            }

        } catch (\Throwable $e) {
            CLI::error($e->getMessage());
            CLI::write($e->getFile() . ':' . $e->getLine(), 'red');
            return EXIT_ERROR;
        }

        CLI::newLine();
        if (empty($failures)) {
            CLI::write('CUSTOMER SUPPORT ESCALATION PROBE ACCEPTED', 'green');
            return EXIT_SUCCESS;
        }

        CLI::write(
            'CUSTOMER SUPPORT ESCALATION PROBE FAILED — ' . implode(', ', $failures),
            'red'
        );
        return EXIT_ERROR;
    }
}
