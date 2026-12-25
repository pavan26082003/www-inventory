<?php
/** Generate or clean one isolated immutable-offer PDF fixture. PHP 7.4 compatible. */

$root = dirname(__DIR__, 3);
if (!defined('APPPATH')) {
    define('APPPATH', $root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR);
}
if (!defined('WRITEPATH')) {
    define('WRITEPATH', $root . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR);
}
require $root . '/tests/appraisals/e2e/bootstrap.php';

use App\Services\HRMS\Recruitment\OfferDocumentService;
use App\Services\HRMS\Recruitment\OfferTemplateRenderer;

$brandId = 999999991;
$offerId = 999999992;
$fixtureDir = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
    . 'hrms' . DIRECTORY_SEPARATOR . 'recruitment' . DIRECTORY_SEPARATOR . 'offers'
    . DIRECTORY_SEPARATOR . $brandId . DIRECTORY_SEPARATOR . $offerId;
$fixtureRoot = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
    . 'hrms' . DIRECTORY_SEPARATOR . 'recruitment' . DIRECTORY_SEPARATOR . 'offers';

if (in_array('--cleanup', $argv, true)) {
    $rootReal = realpath($fixtureRoot);
    $dirReal = realpath($fixtureDir);
    if ($rootReal !== false && $dirReal !== false
        && strpos(strtolower($dirReal), strtolower($rootReal . DIRECTORY_SEPARATOR)) === 0) {
        foreach ((array) glob($dirReal . DIRECTORY_SEPARATOR . 'offer-v1-*.pdf') as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        @rmdir($dirReal);
        @rmdir(dirname($dirReal));
    }
    echo "Fixture cleanup complete.\n";
    exit(0);
}

$offer = array(
    'id' => $offerId,
    'brand_id' => $brandId,
    'brand_name' => 'Northstar Systems India',
    'candidate_name' => 'Aarav Mehta',
    'position_name' => 'Senior Platform Engineer',
    'department_name' => 'Engineering',
    'designation_name' => 'Senior Engineer',
    'branch_name' => 'Bengaluru',
    'employment_type' => 'full_time',
    'reporting_manager_name' => 'Priya Sharma',
    'joining_date' => '2026-09-01',
    'offered_ctc' => '2400000.00',
    'currency_code' => 'INR',
    'probation_months' => '6',
    'expires_on' => '2026-08-10',
    'approved_by_name' => 'People Operations',
);
$template = '<div style="font-family:dejavusans;color:#172033;line-height:1.55">'
    . '<h1 style="font-size:24px;color:#1d4ed8">Employment Offer</h1>'
    . '<p>Dear <strong>{{candidate_name}}</strong>,</p>'
    . '<p>We are pleased to offer you the position of <strong>{{job_title}}</strong> in {{department_name}} at {{company_name}}.</p>'
    . '<table cellpadding="7" cellspacing="0" style="border:1px solid #d7deea;width:100%;border-collapse:collapse">'
    . '<tr><td style="border:1px solid #d7deea"><strong>Location</strong></td><td style="border:1px solid #d7deea">{{branch_name}}</td></tr>'
    . '<tr><td style="border:1px solid #d7deea"><strong>Reporting manager</strong></td><td style="border:1px solid #d7deea">{{reporting_manager}}</td></tr>'
    . '<tr><td style="border:1px solid #d7deea"><strong>Joining date</strong></td><td style="border:1px solid #d7deea">{{joining_date}}</td></tr>'
    . '<tr><td style="border:1px solid #d7deea"><strong>Annual CTC</strong></td><td style="border:1px solid #d7deea">{{currency_code}} {{offered_ctc}}</td></tr>'
    . '<tr><td style="border:1px solid #d7deea"><strong>Probation</strong></td><td style="border:1px solid #d7deea">{{probation_months}} months</td></tr>'
    . '</table>'
    . '<p>This offer remains open until <strong>{{expires_on}}</strong>.</p>'
    . '<p>Sincerely,<br><strong>{{authorized_signatory}}</strong><br>{{company_name}}</p>'
    . '</div>';

$renderer = new OfferTemplateRenderer();
$html = $renderer->render($template, $offer);
$hash = hash('sha256', json_encode(array('offer' => $offer, 'html' => $html), JSON_UNESCAPED_SLASHES));
$service = new OfferDocumentService();
$document = $service->generate($offer, $html, $hash, 1);
$resolved = $service->resolve((string) $document['relative_path']);
if ((string) $resolved['absolute_path'] !== (string) realpath($document['absolute_path'])) {
    throw new RuntimeException('Generated offer PDF did not resolve to its contained immutable path.');
}
$traversalRejected = false;
try {
    $service->resolve('../outside.pdf');
} catch (InvalidArgumentException $e) {
    $traversalRejected = true;
}
if (!$traversalRejected) {
    throw new RuntimeException('Offer PDF traversal guard failed.');
}
echo json_encode($document, JSON_UNESCAPED_SLASHES) . PHP_EOL;
