<?php
$base = 'http://localhost/index.php';
$cookie = dirname(__DIR__, 2) . '/writable/logs/hrms_live_regression_20260901/cookie_admin.txt';

function req($url, $cookie) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_COOKIEFILE=>$cookie,CURLOPT_COOKIEJAR=>$cookie,CURLOPT_HTTPHEADER=>['X-Requested-With: XMLHttpRequest','Accept: application/json,text/html']]);
    $b = curl_exec($ch); $c = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    return [$c, (string)$b];
}

foreach ([177, 2, 41] as $uid) {
    [$c,$b] = req($base.'/hrms/admin/page/employee-list?user_id='.$uid.'&hrms_brand_id=1', $cookie);
    echo "employee-list uid=$uid code=$c session=". (strpos($b,'Session expired')!==false?'expired':'ok') ." fatal=". (stripos($b,'Fatal')!==false?'yes':'no') ." len=".strlen($b)."\n";
    [$c2,$b2] = req($base.'/hrms/admin/employees-data?user_id='.$uid.'&hrms_brand_id=1', $cookie);
    $j = json_decode($b2,true);
    echo "  employees-data code=$c2 success=".($j['success']??'?')." count=". (is_array($j['data']??null)?count($j['data']):(is_array($j['employees']??null)?count($j['employees']):'?')) ."\n";
}
