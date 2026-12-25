<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) { define('FCPATH', $root . DIRECTORY_SEPARATOR); }
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use Config\HRMS_Database;

$db = HRMS_Database::connect();
$pass = 0;
$fail = 0;
function pwd(string $name, bool $ok, string $detail = ''): void { global $pass, $fail; echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($detail !== '' ? ' - ' . $detail : '') . PHP_EOL; $ok ? $pass++ : $fail++; }
function one(mysqli $db, string $sql): array { $r=$db->query($sql); return $r ? ($r->fetch_assoc() ?: array()) : array(); }

$schema = one($db, "SELECT SUM(COLUMN_NAME='details_json') rec_details,SUM(COLUMN_NAME='effective_date') rec_date FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_performance_recommendations'");
$outcomeSchema = one($db, "SELECT SUM(COLUMN_NAME='approved_details_json') outcome_details,SUM(COLUMN_NAME='effective_date') outcome_date FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_performance_outcomes'");
$verificationSchema = one($db, "SELECT SUM(COLUMN_NAME='component_adjustments_json') component_adjustments FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_performance_appraisal_verifications'");
pwd('Workbench recommendation metadata columns installed', (int)($schema['rec_details']??0)===1 && (int)($schema['rec_date']??0)===1);
pwd('Workbench authorized decision metadata columns installed', (int)($outcomeSchema['outcome_details']??0)===1 && (int)($outcomeSchema['outcome_date']??0)===1);
pwd('component calibration storage installed', (int)($verificationSchema['component_adjustments']??0)===1);

$naveen = one($db, "SELECT r.id,r.status,v.status verification_status,v.verified_at,v.original_final_score,v.adjusted_final_score,u.display_name verifier FROM hrms_performance_reviews r INNER JOIN hrms_users employee ON employee.id=r.employee_id AND employee.brand_id=r.brand_id LEFT JOIN hrms_performance_appraisal_verifications v ON v.review_id=r.id AND v.brand_id=r.brand_id LEFT JOIN hrms_users u ON u.id=v.verifier_employee_id AND u.brand_id=v.brand_id WHERE employee.display_name='Naveen Varma' ORDER BY r.id DESC LIMIT 1");
pwd('Naveen finalized appraisal resolves verified actor and timestamp', ($naveen['status']??'')==='finalized' && ($naveen['verification_status']??'')==='verified' && !empty($naveen['verifier']) && !empty($naveen['verified_at']), (string)($naveen['verifier']??'missing'));
pwd('Naveen no-calibration verification preserves original score', $naveen && $naveen['original_final_score']!==null && $naveen['adjusted_final_score']===null);

$hari = one($db, "SELECT o.id,o.decision,o.execution_status,COALESCE(NULLIF(r.appraisal_framework_name_snapshot,''),f.name,'Appraisal') appraisal_name,COALESCE(r.evaluation_from_snapshot,f.evaluation_from) evaluation_from,COALESCE(r.evaluation_to_snapshot,f.evaluation_to) evaluation_to FROM hrms_performance_outcomes o INNER JOIN hrms_users u ON u.id=o.employee_id AND u.brand_id=o.brand_id LEFT JOIN hrms_performance_reviews r ON r.id=o.review_id AND r.brand_id=o.brand_id LEFT JOIN hrms_performance_frameworks f ON f.id=r.framework_id AND f.brand_id=r.brand_id WHERE LOWER(u.display_name)='hari kumar' AND o.outcome_type='increment' ORDER BY o.id DESC LIMIT 1");
pwd('Hari source appraisal metadata resolves through linked framework', !empty($hari['appraisal_name']) && !empty($hari['evaluation_from']) && !empty($hari['evaluation_to']), ($hari['appraisal_name']??'missing').' '.($hari['evaluation_from']??'—').' to '.($hari['evaluation_to']??'—'));
pwd('Hari decision and execution remain separate', ($hari['decision']??'')==='approved' && ($hari['execution_status']??'')==='pending');

echo 'RESULT pass=' . $pass . ' fail=' . $fail . PHP_EOL;
exit($fail === 0 ? 0 : 1);

