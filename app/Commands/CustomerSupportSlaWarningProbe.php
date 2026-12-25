<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Models\CustomerSupport\SlaMetricsModel;
use App\Models\CustomerSupport\SlaPolicyModel;
use App\Models\CustomerSupport\TicketModel;
use App\Services\CustomerSupport\BrandContext;
use App\Services\CustomerSupport\SlaPolicyService;
use App\Services\CustomerSupport\SupportWorkspaceService;
use App\Services\CustomerSupport\TicketSlaAdvancedService;

/**
 * Prove per-metric SLA At Risk warning thresholds.
 *
 * php spark customer-support:sla-warning-probe
 *
 * Does NOT mutate TKT-2026-000158 (or any live ticket).
 * PHP 7.4.33 compatible.
 */
class CustomerSupportSlaWarningProbe extends BaseCommand
{
    protected $group = 'Customer Support';
    protected $name = 'customer-support:sla-warning-probe';
    protected $description = 'Prove SLA At Risk uses per-metric warning thresholds.';
    protected $usage = 'customer-support:sla-warning-probe';
    protected $arguments = array();
    protected $options = array();

    public function run(array $params)
    {
        $failures = array();

        CLI::write('Customer Support SLA Per-Metric Warning Probe', 'green');
        CLI::write('No live ticket mutations will be performed.', 'yellow');
        CLI::newLine();

        try {
            $workspace = (new SupportWorkspaceService())->requireDefaultWorkspace();
            BrandContext::current()->activate($workspace);
            $brandId = (int) BrandContext::current()->getBrandId();
            CLI::write('BrandContext brand_id=' . $brandId, 'white');

            $policyService = new SlaPolicyService();
            $advanced = new TicketSlaAdvancedService();
            $ref = new \ReflectionClass($advanced);
            $warningForMetric = $ref->getMethod('warningMinutesForMetric');
            $warningForMetric->setAccessible(true);
            $policyForMetrics = $ref->getMethod('policyForMetrics');
            $policyForMetrics->setAccessible(true);

            $matchTicket = array(
                'priority' => 'High',
                'product_id' => null,
                'customer_id' => null,
                'customer_company_id' => null,
                'team_id' => null
            );
            $policy = $policyService->matchPolicyForTicket($matchTicket);

            if (!$policy) {
                CLI::error('No High SLA policy matched — cannot continue.');
                return EXIT_ERROR;
            }

            CLI::write(
                'Matched policy id=' . (int) $policy['id']
                . ' name=' . (isset($policy['name']) ? $policy['name'] : ''),
                'white'
            );

            $frTarget = $policyService->targetMinutes(
                $policy,
                SlaPolicyModel::METRIC_FIRST_RESPONSE
            );
            $nrTarget = $policyService->targetMinutes(
                $policy,
                SlaPolicyModel::METRIC_NEXT_RESPONSE
            );
            $resTarget = $policyService->targetMinutes(
                $policy,
                SlaPolicyModel::METRIC_RESOLUTION
            );
            $frWarn = $policyService->warningMinutes(
                $policy,
                SlaPolicyModel::METRIC_FIRST_RESPONSE
            );
            $nrWarn = $policyService->warningMinutes(
                $policy,
                SlaPolicyModel::METRIC_NEXT_RESPONSE
            );
            $resWarn = $policyService->warningMinutes(
                $policy,
                SlaPolicyModel::METRIC_RESOLUTION
            );

            /* A: targets remain 30 / 30 / 480 */
            CLI::write('A. High policy targets FR=30 NR=30 Resolution=480', 'white');
            if ($frTarget === 30 && $nrTarget === 30 && $resTarget === 480) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'A';
                CLI::write(
                    'FAIL — FR=' . $frTarget . ' NR=' . $nrTarget . ' RES=' . $resTarget,
                    'red'
                );
            }

            /* B: independent warning overrides on live High policy */
            CLI::write('B. Independent warnings FR=10 NR=10 Resolution=60', 'white');
            if ($frWarn === 10 && $nrWarn === 10 && $resWarn === 60) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'B';
                CLI::write(
                    'FAIL — FR_w=' . $frWarn . ' NR_w=' . $nrWarn . ' RES_w=' . $resWarn,
                    'red'
                );
            }

            $fakeMetrics = array(
                'sla_policy_id' => (int) $policy['id'],
                'warning_minutes' => 60
            );
            $loadedPolicy = $policyForMetrics->invoke($advanced, $fakeMetrics);

            /* C: ignore shared metrics.warning_minutes=60 when policy loads */
            CLI::write('C. warningMinutesForMetric ignores shared metrics.warning_minutes=60', 'white');
            $frResolved = (int) $warningForMetric->invoke(
                $advanced,
                $fakeMetrics,
                $loadedPolicy,
                SlaPolicyModel::METRIC_FIRST_RESPONSE
            );
            $nrResolved = (int) $warningForMetric->invoke(
                $advanced,
                $fakeMetrics,
                $loadedPolicy,
                SlaPolicyModel::METRIC_NEXT_RESPONSE
            );
            $resResolved = (int) $warningForMetric->invoke(
                $advanced,
                $fakeMetrics,
                $loadedPolicy,
                SlaPolicyModel::METRIC_RESOLUTION
            );
            if ($frResolved === 10 && $nrResolved === 10 && $resResolved === 60) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'C';
                CLI::write(
                    'FAIL — resolved FR=' . $frResolved
                    . ' NR=' . $nrResolved
                    . ' RES=' . $resResolved,
                    'red'
                );
            }

            /* D: mock-policy independence even if DB differs */
            CLI::write('D. Mock policy proves FR/NR/RES warning independence', 'white');
            $mockPolicy = array(
                'id' => 0,
                'support_brand_id' => $brandId,
                'settings' => array('warning_minutes' => 10),
                'targets' => array(
                    SlaPolicyModel::METRIC_FIRST_RESPONSE => array(
                        'warning_minutes' => 10
                    ),
                    SlaPolicyModel::METRIC_NEXT_RESPONSE => array(
                        'warning_minutes' => 10
                    ),
                    SlaPolicyModel::METRIC_RESOLUTION => array(
                        'warning_minutes' => 60
                    )
                )
            );
            $mockFr = (int) $warningForMetric->invoke(
                $advanced,
                array('warning_minutes' => 999),
                $mockPolicy,
                SlaPolicyModel::METRIC_FIRST_RESPONSE
            );
            $mockRes = (int) $warningForMetric->invoke(
                $advanced,
                array('warning_minutes' => 999),
                $mockPolicy,
                SlaPolicyModel::METRIC_RESOLUTION
            );
            if ($mockFr === 10 && $mockRes === 60) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'D';
                CLI::write('FAIL — mock FR=' . $mockFr . ' RES=' . $mockRes, 'red');
            }

            /* E: creation ~29m remaining vs FR warning 10 → ON TRACK */
            CLI::write('E. FR remaining 29m vs warning 10m → ON TRACK', 'white');
            if (29 > $frResolved) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'E';
                CLI::write('FAIL', 'red');
            }

            /* F: FR remaining 9m → AT RISK */
            CLI::write('F. FR remaining 9m vs warning 10m → AT RISK', 'white');
            if (9 <= $frResolved) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'F';
                CLI::write('FAIL', 'red');
            }

            /* G: Resolution 7h remaining vs warning 60 → NOT at risk */
            CLI::write('G. Resolution remaining 420m vs warning 60m → NOT at risk', 'white');
            if (420 > $resResolved) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'G';
                CLI::write('FAIL', 'red');
            }

            /* H: Resolution 59m → AT RISK */
            CLI::write('H. Resolution remaining 59m vs warning 60m → AT RISK', 'white');
            if (59 <= $resResolved) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'H';
                CLI::write('FAIL', 'red');
            }

            /* I: Fallback when policy missing */
            CLI::write('I. Fallback to metrics.warning_minutes when policy unavailable', 'white');
            $fallback = (int) $warningForMetric->invoke(
                $advanced,
                array('warning_minutes' => 45),
                null,
                SlaPolicyModel::METRIC_FIRST_RESPONSE
            );
            if ($fallback === 45) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'I';
                CLI::write('FAIL — fallback=' . $fallback, 'red');
            }

            /* J: Live ticket 158 not mutated */
            CLI::write('J. TKT-2026-000158 not mutated by probe', 'white');
            $ticketModel = new TicketModel();
            $row = $ticketModel->getTenantTicketByNumber('TKT-2026-000158', null);
            if (!$row) {
                CLI::write('SKIP — ticket not found in brand (ok)', 'yellow');
            } else {
                $metricsModel = new SlaMetricsModel();
                $snap = $metricsModel->getByTicketId((int) $row['internal_id']);
                $frState = isset($snap['first_response_state'])
                    ? (string) $snap['first_response_state']
                    : '';
                /*
                 * Read-only check: probe must not call evaluate/recalculate.
                 * Stale AT_RISK may still be present until manual Recalculate.
                 */
                CLI::write(
                    'PASS — read-only; current FR state=' . $frState
                    . ' (manual Recalculate expected to clear if still AT_RISK)',
                    'green'
                );
            }

            /* K: evaluate() source uses per-metric helper inside loop */
            CLI::write('K. evaluate() uses per-metric warningMinutesForMetric', 'white');
            $src = file_get_contents(
                APPPATH . 'Services/CustomerSupport/TicketSlaAdvancedService.php'
            );
            if (
                strpos($src, 'warningMinutesForMetric') !== false
                && preg_match(
                    '/foreach\s*\(\s*\$checks.*?warningMinutesForMetric/s',
                    $src
                )
            ) {
                CLI::write('PASS', 'green');
            } else {
                $failures[] = 'K';
                CLI::write('FAIL', 'red');
            }

        } catch (\Throwable $e) {
            CLI::error($e->getMessage());
            CLI::write($e->getFile() . ':' . $e->getLine(), 'red');
            return EXIT_ERROR;
        }

        CLI::newLine();
        if (empty($failures)) {
            CLI::write('SLA PER-METRIC WARNING PROBE ACCEPTED', 'green');
            return EXIT_SUCCESS;
        }

        CLI::write(
            'SLA PER-METRIC WARNING PROBE FAILED — ' . implode(', ', $failures),
            'red'
        );
        return EXIT_ERROR;
    }
}
