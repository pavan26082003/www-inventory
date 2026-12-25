<?php
/** Disposable local-only HTTP ESS lifecycle. No existing employee is modified. */
if (PHP_SAPI !== 'cli' || !in_array('--write-fixture', $argv, true)) {
    echo "Use --write-fixture for disposable localhost databases and HTTP requests.\n"; exit(2);
}
foreach (array('HRMS_DB_HOST', 'ERP_DB_HOST', 'database.default.hostname') as $key) {
    $host = getenv($key);
    if ($host !== false && $host !== '' && !in_array($host, array('localhost','127.0.0.1','::1'), true)) {
        echo "Refusing non-local database configuration.\n"; exit(2);
    }
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$factor = new mysqli('127.0.0.1','root','mysql','factor_db2',3306);
$erp = new mysqli('127.0.0.1','root','mysql','erp_db',3306);
$hrms = new mysqli('127.0.0.1','root','mysql','hrms_db',3306);
foreach (array($factor,$erp,$hrms) as $db) { $db->set_charset('utf8mb4'); }
$prefix = 'ESS-LOCAL-' . strtoupper(bin2hex(random_bytes(5)));
$email = strtolower($prefix) . '@example.invalid';
$password = 'EssLocal!' . bin2hex(random_bytes(12));
$code = $prefix;
$phone = '9' . str_pad((string) random_int(0,999999999),9,'0',STR_PAD_LEFT);
$factorId = 0; $erpId = 0; $employeeId = 0; $adminSession = '';
$fixtureStage = 'connect';
$employeeCookies = tempnam(sys_get_temp_dir(), 'ess_http_cookie_');
$failures = 0;
function essCheck($label, $ok, $detail = '') {
    global $failures;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ' (' . $detail . ')' : '') . PHP_EOL;
    if (!$ok) { ++$failures; }
}
function essHttp($method, $path, $session = '', $body = null, $cookieFile = '') {
    $curl = curl_init('http://localhost/index.php' . $path);
    $headers = array('Accept: application/json','X-Requested-With: XMLHttpRequest');
    if ($session !== '') { $headers[] = 'Cookie: ci_session=' . $session; }
    if ($body !== null) { $headers[] = 'Content-Type: application/x-www-form-urlencoded'; }
    curl_setopt_array($curl, array(CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_TIMEOUT=>25,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$headers));
    if ($body !== null) { curl_setopt($curl,CURLOPT_POSTFIELDS,http_build_query($body)); }
    if ($cookieFile !== '') {
        curl_setopt($curl,CURLOPT_COOKIEJAR,$cookieFile);
        curl_setopt($curl,CURLOPT_COOKIEFILE,$cookieFile);
    }
    $raw = curl_exec($curl);
    $code = (int) curl_getinfo($curl,CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    return array('code'=>$code,'json'=>json_decode((string)$raw,true),'body'=>(string)$raw,'error'=>$error);
}
function essOne($db, $sql) { $row = $db->query($sql)->fetch_assoc(); return $row ?: array(); }
function essSession($db, $factorId, $email, $brandId) {
    $id = bin2hex(random_bytes(16));
    $values = array('__ci_last_regenerate'=>time(),'user_id'=>(string)$factorId,'type'=>'user',
        'hrms_external_user_id'=>$factorId,'hrms_appusername'=>'ESSLocal',
        'hrms_external_email'=>$email,'hrms_brand_hint_id'=>$brandId);
    $payload=''; foreach ($values as $key=>$value) { $payload .= $key . '|' . serialize($value); }
    $ip='127.0.0.1'; $now=time();
    $stmt=$db->prepare('INSERT INTO ci_sessions(id,ip_address,timestamp,data) VALUES(?,?,?,?)');
    $stmt->bind_param('ssis',$id,$ip,$now,$payload); $stmt->execute(); $stmt->close();
    return $id;
}
try {
    $fixtureStage = 'mapped_organization';
    $org = essOne($hrms,"SELECT b.id branch_id,l.erp_branch_id,d.id department_id,g.id designation_id
        FROM hrms_branches b JOIN hrms_erp_branch_links l ON l.hrms_brand_id=b.brand_id AND l.hrms_branch_id=b.id AND l.status='active'
        JOIN hrms_departments d ON d.brand_id=b.brand_id AND d.status='active'
        JOIN hrms_designations g ON g.brand_id=d.brand_id AND g.department_id=d.id AND g.status='active'
        WHERE b.brand_id=1 AND b.status='active' ORDER BY b.id,d.id,g.id LIMIT 1");
    if (!$org) { throw new RuntimeException('Mapped Arctic Fox organization unavailable.'); }
    $branch=(int)$org['branch_id']; $erpBranch=(int)$org['erp_branch_id'];
    $fixtureStage = 'factor_insert';
    $stmt=$factor->prepare("INSERT INTO users(first_name,last_name,user_type,user_type_1,email,password,status,disable_login,deleted,phone,created_at)
        VALUES('ESS','Fixture','User','staff',?,?,'active',0,0,?,NOW())");
    $hash=password_hash($password,PASSWORD_BCRYPT);
    $stmt->bind_param('sss',$email,$hash,$phone); $stmt->execute(); $factorId=(int)$factor->insert_id; $stmt->close();
    $fixtureStage = 'erp_insert';
    $erpId = ((int)essOne($erp,'SELECT COUNT(*) c FROM erp_users WHERE id='.$factorId)['c'] === 0)
        ? $factorId : (int)essOne($erp,'SELECT MAX(id)+1 id FROM erp_users')['id'];
    $stmt=$erp->prepare("INSERT INTO erp_users(id,external_user_id,identity_source,external_email,display_name,first_name,last_name,email,phone,user_type,status,last_synced_at,created_at)
        VALUES(?,?,'efactor',?,'ESS Fixture','ESS','Fixture',?,?,'employee','active',NOW(),NOW())");
    $stmt->bind_param('iisss',$erpId,$factorId,$email,$email,$phone); $stmt->execute(); $stmt->close();
    $fixtureStage = 'hrms_insert';
    $stmt=$hrms->prepare("INSERT INTO hrms_users(brand_id,branch_id,department_id,designation_id,external_user_id,factor_user_id,external_email,
        employee_code,first_name,last_name,display_name,work_email,mobile,user_type,can_login,joining_date,
        employment_type,employment_stage,main_user_sync_status,main_user_synced_at,factor_verified_at,status,created_at)
        VALUES(1,?,?,?,?,?,?,?,'ESS','Fixture','ESS Fixture',?,?,'employee',0,CURDATE(),
        'full_time','confirmed','synced',NOW(),NOW(),'active',NOW())");
    $dept=(int)$org['department_id']; $designation=(int)$org['designation_id'];
    $stmt->bind_param('iiiiissss',$branch,$dept,$designation,$erpId,$factorId,$email,$code,$email,$phone);
    $stmt->execute(); $employeeId=(int)$hrms->insert_id; $stmt->close();
    $fixtureStage = 'admin_session';
    $adminSession=essSession($factor,177,'prafulsshah@yahoo.com',1);
    $path='/hrms/admin/employees/' . $employeeId;
    $fixtureStage = 'http_lifecycle';

    $hrms->query('UPDATE hrms_users SET branch_id=NULL WHERE id=' . $employeeId . ' AND employee_code=\'' . $hrms->real_escape_string($code) . '\'');
    $missing=essHttp('GET',$path.'/access-check',$adminSession);
    $m=$missing['json']['data'] ?? array();
    essCheck('missing branch preflight blocks Enable and Restore', $missing['code']===200 && empty($m['can_enable']) && empty($m['can_restore'])
        && strpos((string)($m['review_reason'] ?? ''),'Assign the employee')!==false);
    $blocked=essHttp('POST',$path.'/access',$adminSession,array('access_level'=>'employee'));
    essCheck('missing branch backend rejects save', in_array($blocked['code'],array(409,422),true));
    $hrms->query('UPDATE hrms_users SET branch_id=' . $branch . ' WHERE id=' . $employeeId . ' AND employee_code=\'' . $hrms->real_escape_string($code) . '\'');

    $pre=essHttp('GET',$path.'/access-check',$adminSession);
    $p=$pre['json']['data'] ?? array();
    essCheck('verified first-time preflight enables action', $pre['code']===200 && !empty($p['can_enable']) && empty($p['scope_conflict']));
    $save=essHttp('POST',$path.'/access',$adminSession,array('access_level'=>'employee'));
    essCheck('authenticated Save & Enable Access HTTP request', $save['code']===200 && !empty($save['json']['success'])
        && !empty($save['json']['data']['login_enabled']), 'HTTP ' . $save['code']);
    $count=(int)essOne($erp,'SELECT COUNT(*) c FROM erp_user_brand_access WHERE user_id=' . $erpId . ' AND brand_id=1 AND branch_id=' . $erpBranch . " AND access_status='active'")['c'];
    $members=(int)essOne($erp,'SELECT COUNT(*) c FROM erp_brand_members WHERE user_id=' . $erpId . " AND brand_id=1 AND member_status='active'")['c'];
    $grants=(int)essOne($erp,'SELECT COUNT(*) c FROM erp_user_module_access WHERE user_id=' . $erpId . ' AND brand_id=1 AND branch_id=' . $erpBranch . " AND module_key='hrms' AND access_status='active' AND access_level='viewer'")['c'];
    $erpRoles=(int)essOne($erp,'SELECT COUNT(*) c FROM erp_user_roles ur JOIN erp_roles r ON r.id=ur.role_id WHERE ur.user_id=' . $erpId . " AND ur.brand_id=1 AND ur.module_key='hrms' AND ur.status='active' AND r.role_key IN ('employee','hrms_employee')")['c'];
    $localRoles=(int)essOne($hrms,'SELECT COUNT(*) c FROM hrms_user_roles ur JOIN hrms_roles r ON r.id=ur.role_id WHERE ur.user_id=' . $employeeId . " AND ur.brand_id=1 AND ur.status='active' AND r.role_key='employee'")['c'];
    essCheck('branch-scoped membership, viewer grant and both employee roles committed',
        $count===1 && $members===1 && $grants===1 && $erpRoles===1 && $localRoles===1);
    $repeat=essHttp('POST',$path.'/access',$adminSession,array('access_level'=>'employee'));
    $afterRepeat=(int)essOne($erp,'SELECT COUNT(*) c FROM erp_user_brand_access WHERE user_id=' . $erpId . ' AND brand_id=1')['c'];
    essCheck('repeated Save is idempotent', $repeat['code']===200 && $afterRepeat===1);

    $login=essHttp('POST','/signin/authenticate','',array('email'=>$email,'password'=>$password,'user_type'=>'User'),$employeeCookies);
    $self=essHttp('GET','/hrms/admin/page/employee-details?employee_id='.$employeeId,'',null,$employeeCookies);
    essCheck('actual Factor employee sign-in reaches own HRMS profile', in_array($login['code'],array(200,302,303),true)
        && $self['code']===200 && strpos($self['body'],$code)!==false
        && strpos($self['body'],'ESS Fixture')!==false,
        'login HTTP '.$login['code'].', profile HTTP '.$self['code']
        .', code='.(strpos($self['body'],$code)!==false?'yes':'no')
        .', fixture='.(strpos($self['body'],'ESS Fixture')!==false?'yes':'no')
        .', bytes='.strlen($self['body']));
    $denied=essHttp('POST',$path.'/access','',array('access_level'=>'manager'),$employeeCookies);
    essCheck('employee cannot grant access', in_array($denied['code'],array(401,403),true));

    $erp->query("UPDATE erp_user_module_access SET access_status='inactive' WHERE user_id=" . $erpId . " AND brand_id=1 AND module_key='hrms'");
    $hrms->query('UPDATE hrms_users SET can_login=0 WHERE id=' . $employeeId);
    $revoked=essHttp('GET',$path.'/access-check',$adminSession);
    $r=$revoked['json']['data'] ?? array();
    essCheck('revoked grant offers Restore, not Enable', $revoked['code']===200 && !empty($r['can_restore']) && empty($r['can_enable']));
    $normal=essHttp('POST',$path.'/access',$adminSession,array('access_level'=>'employee'));
    essCheck('normal Enable cannot restore revoked grant', $normal['code']===409);
    $unconfirmed=essHttp('POST',$path.'/access',$adminSession,array('access_level'=>'employee','reinstate'=>'1'));
    essCheck('Restore without confirmation is rejected', $unconfirmed['code']===422);
    $restore=essHttp('POST',$path.'/access',$adminSession,array('access_level'=>'employee',
        'reinstate'=>'1','confirm_reinstate'=>'reinstate_employee_access'));
    essCheck('explicit Restore commits access', $restore['code']===200 && !empty($restore['json']['data']['login_enabled']));
    essCheck('Restore reuses grant row', (int)essOne($erp,'SELECT COUNT(*) c FROM erp_user_module_access WHERE user_id=' . $erpId . " AND brand_id=1 AND module_key='hrms'")['c']===1);

    $other=essOne($erp,'SELECT id FROM erp_branches WHERE brand_id=1 AND id<>' . $erpBranch . " AND status='active' ORDER BY id LIMIT 1");
    if ($other) {
        $otherBranch=(int)$other['id'];
        $erp->query('UPDATE erp_user_brand_access SET branch_id=' . $otherBranch . ' WHERE user_id=' . $erpId . ' AND brand_id=1');
        $erp->query("UPDATE erp_user_module_access SET branch_id=" . $otherBranch . " WHERE user_id=" . $erpId . " AND brand_id=1 AND module_key='hrms'");
        $hrms->query('UPDATE hrms_users SET can_login=0 WHERE id=' . $employeeId);
        $conflict=essHttp('GET',$path.'/access-check',$adminSession);
        $c=$conflict['json']['data'] ?? array();
        essCheck('different branch offers Review only', $conflict['code']===200 && !empty($c['scope_conflict'])
            && empty($c['can_enable']) && empty($c['can_restore']));
        $noOverwrite=essHttp('POST',$path.'/access',$adminSession,array('access_level'=>'employee'));
        essCheck('save does not overwrite foreign branch', in_array($noOverwrite['code'],array(409,422),true)
            && (int)essOne($erp,'SELECT branch_id FROM erp_user_brand_access WHERE user_id=' . $erpId . ' AND brand_id=1')['branch_id']===$otherBranch);
    } else { echo "UNVERIFIED branch conflict HTTP: no second active ERP branch.\n"; }
} catch (Throwable $e) {
    essCheck('fixture execution',false,$fixtureStage . ' / ' . get_class($e) . ' / code ' . (int)$e->getCode());
} finally {
    // Exact disposable IDs only. Existing employees 185/280 are never changed.
    if ($employeeId>0) {
        $hrms->query("DELETE FROM hrms_audit_logs WHERE brand_id=1 AND record_table='hrms_users' AND record_id=".$employeeId);
        $hrms->query('DELETE FROM hrms_user_roles WHERE brand_id=1 AND user_id='.$employeeId);
        $hrms->query('DELETE FROM hrms_users WHERE brand_id=1 AND id='.$employeeId." AND employee_code='".$hrms->real_escape_string($code)."'");
    }
    if ($erpId>0) {
        $erp->query("DELETE FROM erp_user_roles WHERE brand_id=1 AND user_id=".$erpId." AND module_key='hrms'");
        $erp->query("DELETE FROM erp_user_module_access WHERE brand_id=1 AND user_id=".$erpId." AND module_key='hrms'");
        $erp->query('DELETE FROM erp_user_brand_access WHERE brand_id=1 AND user_id='.$erpId);
        $erp->query('DELETE FROM erp_brand_members WHERE brand_id=1 AND user_id='.$erpId);
        $erp->query('DELETE FROM erp_users WHERE id='.$erpId.' AND external_user_id='.$factorId);
    }
    if ($factorId>0) {
        $factor->query('DELETE FROM users WHERE id='.$factorId." AND email='".$factor->real_escape_string($email)."'");
    }
    if ($adminSession!=='') {
        $factor->query("DELETE FROM ci_sessions WHERE id='".$factor->real_escape_string($adminSession)."'");
    }
    if (is_file($employeeCookies)) {
        foreach (file($employeeCookies, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $parts = explode("\t", $line);
            if (count($parts) >= 7 && $parts[5] === 'ci_session' && preg_match('/^[0-9a-v]{32}$/', $parts[6])) {
                $factor->query("DELETE FROM ci_sessions WHERE id='".$factor->real_escape_string($parts[6])."'");
            }
        }
        unlink($employeeCookies);
    }
    essCheck('disposable HRMS, ERP and Factor identity removed',
        ($employeeId===0 || (int)essOne($hrms,'SELECT COUNT(*) c FROM hrms_users WHERE id='.$employeeId)['c']===0)
        && ($erpId===0 || (int)essOne($erp,'SELECT COUNT(*) c FROM erp_users WHERE id='.$erpId)['c']===0)
        && ($factorId===0 || (int)essOne($factor,'SELECT COUNT(*) c FROM users WHERE id='.$factorId)['c']===0));
    if ($erpId>0 && $employeeId>0) {
        essCheck('disposable grants, roles and audit rows removed',
            (int)essOne($erp,'SELECT COUNT(*) c FROM erp_user_brand_access WHERE user_id='.$erpId)['c']===0
            && (int)essOne($erp,'SELECT COUNT(*) c FROM erp_brand_members WHERE user_id='.$erpId)['c']===0
            && (int)essOne($erp,'SELECT COUNT(*) c FROM erp_user_module_access WHERE user_id='.$erpId)['c']===0
            && (int)essOne($erp,'SELECT COUNT(*) c FROM erp_user_roles WHERE user_id='.$erpId)['c']===0
            && (int)essOne($hrms,'SELECT COUNT(*) c FROM hrms_user_roles WHERE user_id='.$employeeId)['c']===0
            && (int)essOne($hrms,'SELECT COUNT(*) c FROM hrms_audit_logs WHERE record_id='.$employeeId." AND record_table='hrms_users'")['c']===0);
    }
    $hrms->close(); $erp->close(); $factor->close();
}
exit($failures ? 1 : 0);
