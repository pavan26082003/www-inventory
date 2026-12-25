<?php
/**
 * Smoke tests for Factor statutory identifiers (local only).
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = dirname(__DIR__, 2);
require $root . '/app/Services/Factor/FactorSensitiveCipher.php';
require $root . '/app/Services/Factor/FactorConnection.php';
require $root . '/app/Models/Factor/FactorStatutoryIdentifierModel.php';
require $root . '/app/Models/Factor/FactorMembershipModel.php';
require $root . '/app/Models/Factor/FactorBankAccountModel.php';
require $root . '/app/Models/Factor/FactorBankDestinationModel.php';
require $root . '/app/Services/Factor/FactorBankService.php';
require $root . '/app/Services/Factor/FactorStatutoryIdentityService.php';

use App\Models\Factor\FactorStatutoryIdentifierModel;
use App\Services\Factor\FactorStatutoryIdentityService;
use App\Services\Factor\FactorSensitiveCipher;

$pass = 0;
$fail = 0;
function check($label, $ok, $detail = '')
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "PASS  {$label}\n";
    } else {
        $fail++;
        echo "FAIL  {$label}" . ($detail !== '' ? " :: {$detail}" : '') . "\n";
    }
}

putenv('FACTOR_SENSITIVE_KEY=local-smoke-factor-sensitive-key-32b');
$_ENV['FACTOR_SENSITIVE_KEY'] = 'local-smoke-factor-sensitive-key-32b';

$factor = @new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2');
check('factor_db2 connected', $factor && !$factor->connect_errno, $factor ? $factor->connect_error : 'no mysqli');

$model = new FactorStatutoryIdentifierModel($factor);
check('statutory table ready', $model->tableReady());

$enc = FactorSensitiveCipher::encrypt('ABCDE1234F');
$dec = FactorSensitiveCipher::decrypt($enc);
check('cipher round-trip', $enc !== null && $dec === 'ABCDE1234F', $dec === null ? 'encrypt/decrypt unavailable' : ('got=' . $dec));

$mysqli = @new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
$row = $mysqli && !$mysqli->connect_errno
    ? $mysqli->query("SELECT id, brand_id, factor_user_id FROM hrms_users WHERE user_type='employee' AND factor_user_id > 0 AND status='active' ORDER BY id ASC LIMIT 1")->fetch_assoc()
    : null;

if (!$row) {
    check('linked employee exists for API smoke', false, 'no linked employee in hrms_db');
} else {
    $factorUserId = (int) $row['factor_user_id'];
    $brandId = (string) $row['brand_id'];
    // Avoid FactorBankService DB bootstrap outside CI; self-actor auth is sufficient.
    $auth = new class {
        public function assertActor($targetUserId, $actorUserId, $brandId = '')
        {
            if ((int) $actorUserId > 0 && (int) $actorUserId === (int) $targetUserId) {
                return array('ok' => true);
            }
            return array('ok' => false, 'message' => 'Unauthorized acting user.');
        }
    };
    $svc = new FactorStatutoryIdentityService($model, $auth);
    $save = $svc->saveForUser($factorUserId, $factorUserId, $brandId, array(
        'pan' => 'ABCDE1234F',
        'uan' => '123456789012',
        'esi_number' => 'ESI998877',
    ));
    check('save statutory identifiers', !empty($save['ok']), (string) ($save['message'] ?? json_encode($save)));
    $getMasked = $svc->getForUser($factorUserId, $factorUserId, $brandId, false);
    check('get masked identifiers', !empty($getMasked['ok']) && empty($getMasked['identifiers']['pan']));
    check('masked pan last4', ($getMasked['identifiers']['pan_last4'] ?? '') === '234F', json_encode($getMasked['identifiers'] ?? array()));
    $getReveal = $svc->getForUser($factorUserId, $factorUserId, $brandId, true);
    check('reveal pan', ($getReveal['identifiers']['pan'] ?? '') === 'ABCDE1234F');
    check('reveal uan', ($getReveal['identifiers']['uan'] ?? '') === '123456789012');
}

$profiles = (int) $mysqli->query('SELECT COUNT(*) c FROM hrms_employee_statutory_profiles')->fetch_assoc()['c'];
$linked = (int) $mysqli->query("SELECT COUNT(*) c FROM hrms_users WHERE user_type='employee' AND factor_user_id > 0")->fetch_assoc()['c'];
$unlinked = (int) $mysqli->query("SELECT COUNT(*) c FROM hrms_users WHERE user_type='employee' AND (factor_user_id IS NULL OR factor_user_id = 0)")->fetch_assoc()['c'];
$banks = (int) $factor->query('SELECT COUNT(*) c FROM user_bank_accounts WHERE deleted=0')->fetch_assoc()['c'];
$docs = (int) $factor->query('SELECT COUNT(*) c FROM user_documents WHERE deleted=0')->fetch_assoc()['c'];
$stat = (int) $factor->query('SELECT COUNT(*) c FROM user_statutory_identifiers')->fetch_assoc()['c'];

echo "STATS hrms_statutory_profiles={$profiles} linked_employees={$linked} unlinked={$unlinked} factor_banks={$banks} factor_docs={$docs} factor_statutory_rows={$stat}\n";
echo ($fail === 0 ? 'SMOKE_OK' : 'SMOKE_FAIL') . " pass={$pass} fail={$fail}\n";
exit($fail === 0 ? 0 : 1);
