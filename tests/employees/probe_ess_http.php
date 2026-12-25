<?php
/** Local-only authenticated HTTP probe. Creates and removes a disposable CI session. */
if (PHP_SAPI !== 'cli') { exit(2); }
$db = new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
if ($db->connect_errno) { echo "Local Factor database unavailable.\n"; exit(2); }
$session = bin2hex(random_bytes(16));
$values = array(
    '__ci_last_regenerate' => time(), 'user_id' => '177', 'type' => 'user',
    'hrms_external_user_id' => 177, 'hrms_appusername' => 'ESSLocalProbe',
    'hrms_external_email' => 'prafulsshah@yahoo.com', 'hrms_brand_hint_id' => 1,
);
$payload = '';
foreach ($values as $key => $value) { $payload .= $key . '|' . serialize($value); }
$ip = '127.0.0.1'; $now = time();
$stmt = $db->prepare('INSERT INTO ci_sessions(id,ip_address,timestamp,data) VALUES(?,?,?,?)');
$stmt->bind_param('ssis', $session, $ip, $now, $payload);
try {
    if (!$stmt->execute()) { throw new RuntimeException('Session fixture unavailable.'); }
    $url = 'http://localhost/index.php/hrms/admin/employees/3304/access-check';
    $curl = curl_init($url);
    curl_setopt_array($curl, array(CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_TIMEOUT=>15,CURLOPT_HTTPHEADER=>array('Cookie: ci_session=' . $session,
            'Accept: application/json','X-Requested-With: XMLHttpRequest')));
    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    $json = json_decode((string) $body, true);
    echo 'Authenticated access-check HTTP ' . $status . ' / response '
        . (is_array($json) ? (!empty($json['success']) ? 'success' : 'denied') : 'not JSON') . PHP_EOL;
} finally {
    $stmt->close();
    $del = $db->prepare('DELETE FROM ci_sessions WHERE id=?');
    $del->bind_param('s', $session); $del->execute(); $del->close(); $db->close();
}
