<?php
// CLI only. Temporary tables on a local configured connection; never real grants.
if (PHP_SAPI !== 'cli') { exit(1); }
chdir(dirname(__DIR__, 2));
require 'app/Services/HRMS/Employees/EmployeeAccessDiagnostics.php';
require 'app/Services/ERP/ErpFactorUserProvisionService.php';
require 'app/Config/ERP_Database.php';
use App\Services\HRMS\Employees\EmployeeAccessDiagnostics as Trace;
use App\Services\ERP\ErpFactorUserProvisionService as Provision;
$failures = 0;
function checkDiagnostic($label, $ok) {
    global $failures;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
    if (!$ok) { ++$failures; }
}
$entry=new ReflectionMethod(Provision::class,'provisionEmployeeHrmsAccess');
$operations=new ReflectionMethod(Provision::class,'provisionEmployeeHrmsAccessOperations');
checkDiagnostic('ERP provisioner entry exists and accepts eight caller arguments',
    $entry->isPublic() && $entry->getNumberOfRequiredParameters()===8);
checkDiagnostic('ERP provisioner internal operation exists', $operations->isPrivate()
    && $operations->getNumberOfRequiredParameters()===8);
$files=array('app/Services/HRMS/Employees/EmployeeAccessDiagnostics.php',
 'app/Services/HRMS/Employees/EmployeeDigitalAccessService.php','app/Services/ERP/ErpFactorUserProvisionService.php',
 'API/V1/HRMS/HRMSEmployeesApiController.php','app/Services/HRMS/Employees/EmployeeAccessReverificationService.php',
 'app/Views/Hrms/pages/employees/details.php');
foreach ($files as $file) {
    $issues=array();
    foreach (token_get_all(file_get_contents($file)) as $token) {
        if (!is_array($token)) { continue; }
        if (in_array(token_name($token[0]),array('T_NULLSAFE_OBJECT_OPERATOR','T_MATCH','T_ATTRIBUTE','T_READONLY','T_ENUM'),true)
            || ($token[0]===T_STRING && in_array(strtolower($token[1]),array('str_contains','str_starts_with','str_ends_with','array_is_list','get_debug_type','json_validate'),true))) { $issues[]=$token[2]; }
    }
    checkDiagnostic('PHP74 static tokens '.$file, !$issues);
}
$context = array('main_user_id'=>9001,'factor_user_id'=>9001,'erp_user_id'=>243,
    'erp_brand_id'=>10,'brand_id'=>10,'erp_can_access'=>1,'can_login'=>1,'status'=>'active','erp_access_level'=>'owner',
    'erp_context'=>array('brand_id'=>10,'erp_user'=>array('id'=>243,'external_user_id'=>9001,'identity_source'=>'efactor')));
checkDiagnostic('release browser diagnostics disabled', !Trace::allowed($context,9001,3314,'POST','employee'));
foreach (array('erp_user_id'=>244,'brand_id'=>11,'erp_brand_id'=>11,'erp_access_level'=>'admin','can_login'=>0,'factor_user_id'=>9002) as $key=>$value) {
    $bad=$context; $bad[$key]=$value;
    checkDiagnostic('scope denies ' . $key, !Trace::allowed($bad,9001,3314,'POST','employee'));
}
checkDiagnostic('no authenticated session denied', !Trace::allowed($context,0,3314,'POST','employee'));
checkDiagnostic('other employee denied', !Trace::allowed($context,9001,3315,'POST','employee'));
checkDiagnostic('GET denied', !Trace::allowed($context,9001,3314,'GET','employee'));
checkDiagnostic('manager action denied', !Trace::allowed($context,9001,3314,'POST','manager'));
$phpCases=array(
    'type_error'=>new TypeError('secret@email.test /private/path'),
    'argument_count_error'=>new ArgumentCountError('secret@email.test /private/path'),
    'undefined_method'=>new Error('Call to undefined method Secret::work()'),
    'class_not_found'=>new Error('Class Secret\\Missing not found'),
    'parse_error'=>new ParseError('private parse detail'));
foreach ($phpCases as $subtype=>$error) {
    $caseTrace=new Trace(true); $caseTrace->begin('erp_provisioner_construction');
    $caseTrace->capture(new RuntimeException('wrapper',0,$error));
    $payload=$caseTrace->payload();
    checkDiagnostic('safe PHP subtype '.$subtype, $payload['exception_category']===$subtype
        && strpos(json_encode($payload),'Secret')===false && strpos(json_encode($payload),'private')===false);
}
$hidden=new Trace(false); $hidden->capture(new RuntimeException('secret SQL password /srv/private/path email@example.test'));
checkDiagnostic('disabled payload empty', $hidden->payload()===array());
$trace=new Trace(true); $trace->begin('erp_brand_member_insert_or_update');
$trace->capture(new RuntimeException('secret SQL password /srv/private/path email@example.test'));
$trace->begin('outer_wrapper'); $trace->capture(new RuntimeException('wrapped')); $trace->complete();
checkDiagnostic('first failure retained and no false completion', $trace->payload()['failed_stage']==='erp_brand_member_insert_or_update' && !$trace->payload()['completed_stages']);
checkDiagnostic('no message/path/PII leakage', strpos(json_encode($trace->payload()),'secret')===false && strpos(json_encode($trace->payload()),'example.test')===false);
$trace->rollback('erp',new class { public function rollback() { return false; } });
checkDiagnostic('false rollback reported failed', $trace->payload()['rollback_status']==='failed' && !$trace->payload()['retry_safe']);
$trace->rollback('hrms',new class { public function rollback() { throw new RuntimeException('private'); } });
checkDiagnostic('throwing rollback reported failed', $trace->payload()['rollbacks']['hrms']==='failed');

$host=getenv('ERP_DB_HOST');
if ($host && !in_array($host,array('localhost','127.0.0.1','::1'),true)) { echo "BLOCKED non-local database\n"; exit(2); }
$db=Config\ERP_Database::connect();
echo 'Local engine: ' . $db->server_info . '; PHP ' . PHP_VERSION . PHP_EOL;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db->query("SET SESSION sql_mode='STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
$definitions=array(
 'erp_users'=>"id INT PRIMARY KEY,external_user_id INT,identity_source VARCHAR(20),status VARCHAR(20)",
 'erp_roles'=>"id INT PRIMARY KEY,module_key VARCHAR(20),role_key VARCHAR(40),status VARCHAR(20),brand_id INT NULL",
 'erp_user_brand_access'=>"id INT AUTO_INCREMENT PRIMARY KEY,user_id INT,brand_id INT,branch_id INT NULL,access_status VARCHAR(20),is_default INT,created_by_user_id INT,updated_by_user_id INT,created_at DATETIME,updated_at DATETIME",
 'erp_brand_members'=>"id INT AUTO_INCREMENT PRIMARY KEY,brand_id INT,user_id INT,member_type VARCHAR(20),member_status VARCHAR(20),joined_at DATETIME,left_at DATETIME,created_by_user_id INT,updated_by_user_id INT,created_at DATETIME,updated_at DATETIME,UNIQUE KEY pair_key(brand_id,user_id)",
 'erp_user_module_access'=>"id INT AUTO_INCREMENT PRIMARY KEY,user_id INT,brand_id INT,branch_id INT NULL,module_key VARCHAR(20),access_status VARCHAR(20),access_level VARCHAR(20),created_by_user_id INT,updated_by_user_id INT,created_at DATETIME,updated_at DATETIME",
 'erp_user_roles'=>"id INT AUTO_INCREMENT PRIMARY KEY,user_id INT,brand_id INT,branch_id INT NULL,module_key VARCHAR(20),role_id INT,is_primary INT,status VARCHAR(20),assigned_by_user_id INT,assigned_at DATETIME,created_at DATETIME,updated_at DATETIME"
);
function fixtures($db,$definitions,$broken='') {
    foreach ($definitions as $table=>$ddl) {
        $db->query('DROP TEMPORARY TABLE IF EXISTS ' . $table);
        if ($broken==='lookup' && $table==='erp_user_brand_access') { $ddl=str_replace('access_status VARCHAR(20)','wrong_status VARCHAR(20)',$ddl); }
        if ($broken===$table) { $ddl.=', mandatory_test_field INT NOT NULL'; }
        $db->query('CREATE TEMPORARY TABLE ' . $table . ' (' . $ddl . ') ENGINE=InnoDB');
    }
    $db->query("INSERT INTO erp_users VALUES(700,800,'efactor','active')");
    $db->query("INSERT INTO erp_roles VALUES(1,'hrms','hrms_employee','active',NULL)");
}
try {
    foreach (array('success','lookup','erp_brand_members','erp_user_module_access','erp_user_roles') as $scenario) {
        fixtures($db,$definitions,$scenario);
        $trace=new Trace(true); $service=new Provision($trace); $db->begin_transaction(); $trace->transaction('erp','started');
        $result=null;
        try { $result=$service->provisionEmployeeHrmsAccess($db,700,800,10,'employee',243,25,false); }
        catch (Throwable $error) { $trace->capture(new RuntimeException('intermediate wrapper',0,$error)); }
        if ($scenario==='success') {
            checkDiagnostic('new membership creation', !empty($result['ok']) && (int)$db->query('SELECT COUNT(*) FROM erp_brand_members')->fetch_row()[0]===1);
            $again=$service->provisionEmployeeHrmsAccess($db,700,800,10,'employee',243,25,false);
            checkDiagnostic('idempotent provisioning unchanged', !empty($again['ok']) && (int)$db->query('SELECT COUNT(*) FROM erp_user_roles')->fetch_row()[0]===1);
            checkDiagnostic('role stage completed', in_array('erp_employee_role_assignment',$trace->payload()['completed_stages'],true));
            foreach (array('erp_provisioner_method_entry','erp_provisioner_operations_entry','erp_identity_checkpoint_entered','erp_identity_confirmation') as $entry) {
                checkDiagnostic('ERP boundary '.$entry,in_array($entry,$trace->payload()['completed_stages'],true));
            }
        } else {
            $expected=array('lookup'=>'erp_brand_access_lookup','erp_brand_members'=>'erp_brand_member_insert_or_update','erp_user_module_access'=>'erp_module_grant_insert_or_update','erp_user_roles'=>'erp_employee_role_assignment');
            $p=$trace->payload();
            checkDiagnostic($scenario.' precise failed checkpoint', $p['failed_stage']===$expected[$scenario]);
            checkDiagnostic($scenario.' driver codes and operation', $p['mysql_errno']>0 && strlen($p['sqlstate'])===5 && $p['operation']===($scenario==='lookup'?'prepare':'execute'));
            checkDiagnostic($scenario.' not marked complete', !in_array($expected[$scenario],$p['completed_stages'],true));
        }
        $trace->rollback('erp',$db);
        checkDiagnostic($scenario.' confirmed actual rollback', $trace->payload()['rollbacks']['erp']==='confirmed');
    }
    fixtures($db,$definitions);
    $db->begin_transaction();
    $db->query("INSERT INTO erp_user_brand_access(user_id,brand_id,branch_id,access_status) VALUES(700,10,99,'active')");
    $result=(new Provision())->provisionEmployeeHrmsAccess($db,700,800,10,'employee',243,25,false);
    checkDiagnostic('foreign branch membership denied', empty($result['ok']) && $result['stage']==='membership_scope');
    $db->rollback();

    fixtures($db,$definitions);
    $db->begin_transaction();
    $db->query("INSERT INTO erp_user_brand_access(user_id,brand_id,branch_id,access_status) VALUES(700,10,25,'active')");
    $db->query("INSERT INTO erp_brand_members(brand_id,user_id,member_status) VALUES(10,700,'active')");
    $db->query("INSERT INTO erp_user_module_access(user_id,brand_id,branch_id,module_key,access_status,access_level) VALUES(700,10,99,'hrms','active','viewer')");
    $result=(new Provision())->provisionEmployeeHrmsAccess($db,700,800,10,'employee',243,25,false);
    checkDiagnostic('foreign branch HRMS grant denied', empty($result['ok']) && $result['stage']==='grant_scope');
    $db->rollback();

    fixtures($db,$definitions);
    $db->begin_transaction();
    $db->query("INSERT INTO erp_user_brand_access(user_id,brand_id,branch_id,access_status) VALUES(700,10,25,'inactive')");
    $db->query("INSERT INTO erp_brand_members(brand_id,user_id,member_status) VALUES(10,700,'inactive')");
    $service=new Provision();
    $normal=$service->provisionEmployeeHrmsAccess($db,700,800,10,'employee',243,25,false);
    $restored=$service->provisionEmployeeHrmsAccess($db,700,800,10,'employee',243,25,true);
    checkDiagnostic('revoked membership requires explicit restoration', empty($normal['ok']) && $normal['stage']==='membership' && !empty($restored['ok']));
    checkDiagnostic('restoration reuses membership rows', (int)$db->query('SELECT COUNT(*) FROM erp_user_brand_access')->fetch_row()[0]===1
        && (int)$db->query('SELECT COUNT(*) FROM erp_brand_members')->fetch_row()[0]===1);
    $db->rollback();

    fixtures($db,$definitions);
    $db->begin_transaction();
    $db->query("INSERT INTO erp_user_module_access(user_id,brand_id,branch_id,module_key,access_status,access_level) VALUES(700,10,25,'hrms','inactive','viewer')");
    $service=new Provision();
    $normal=$service->provisionEmployeeHrmsAccess($db,700,800,10,'employee',243,25,false);
    $restored=$service->provisionEmployeeHrmsAccess($db,700,800,10,'employee',243,25,true);
    checkDiagnostic('revoked HRMS grant requires explicit restoration', empty($normal['ok']) && $normal['stage']==='grant' && !empty($restored['ok']));
    checkDiagnostic('restoration reuses grant row', (int)$db->query('SELECT COUNT(*) FROM erp_user_module_access')->fetch_row()[0]===1);
    $db->rollback();

    fixtures($db,$definitions);
    $db->begin_transaction();
    $differentBrand=(new Provision())->provisionEmployeeHrmsAccess($db,700,800,3,'employee',243,25,false);
    checkDiagnostic('distinct ERP company ID used', !empty($differentBrand['ok'])
        && (int)$db->query('SELECT COUNT(*) FROM erp_user_brand_access WHERE brand_id=3')->fetch_row()[0]===1
        && (int)$db->query('SELECT COUNT(*) FROM erp_user_brand_access WHERE brand_id=2')->fetch_row()[0]===0);
    $db->rollback();
    // Exercise false-return mode as used by the configured ERP connector.
    fixtures($db,$definitions,'erp_brand_members'); mysqli_report(MYSQLI_REPORT_OFF);
    $trace=new Trace(true); $service=new Provision($trace); $db->begin_transaction();
    $result=$service->provisionEmployeeHrmsAccess($db,700,800,10,'employee',243,25,false);
    checkDiagnostic('nonthrowing INSERT retains precise operation in result', empty($result['ok']) && $result['diagnostics']['failed_stage']==='erp_brand_member_insert_or_update' && $result['diagnostics']['operation']==='execute');
    $db->rollback();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    fixtures($db,$definitions);
    $method=new ReflectionMethod(Provision::class,'run'); $method->setAccessible(true);
    foreach (array('prepare','bind','duplicate') as $case) {
        $trace=new Trace(true); $trace->begin('erp_brand_member_insert_or_update'); $service=new Provision($trace);
        try {
            if ($case==='prepare') { $method->invoke($service,$db,'INSERT INTO erp_brand_members(no_such_column) VALUES(?)','i',array(1)); }
            elseif ($case==='bind') { $method->invoke($service,$db,'INSERT INTO erp_brand_members(brand_id) VALUES(?)','ii',array(1)); }
            else {
                $db->query('INSERT INTO erp_brand_members(brand_id,user_id) VALUES(10,700)');
                $method->invoke($service,$db,'INSERT INTO erp_brand_members(brand_id,user_id) VALUES(?,?)','ii',array(10,700));
            }
        } catch (Throwable $error) { $trace->capture(new RuntimeException('wrapped',0,$error)); }
        $p=$trace->payload();
        checkDiagnostic($case.' operation captured', $p['operation']===($case==='duplicate'?'execute':$case));
        if ($case==='duplicate') { checkDiagnostic('duplicate errno 1062 SQLSTATE 23000', $p['mysql_errno']===1062 && $p['sqlstate']==='23000'); }
    }
} finally {
    foreach ($definitions as $table=>$ddl) { $db->query('DROP TEMPORARY TABLE IF EXISTS '.$table); }
    $db->close();
}
exit($failures ? 1 : 0);
