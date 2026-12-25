<?php
$base = getenv('HRMS_BASE') ?: 'http://localhost/index.php';
$out = dirname(__DIR__, 2) . '/writable/logs/hrms_live_regression_20260901';
if (!is_dir($out)) mkdir($out, 0770, true);
$cookie = $out . '/cookie_admin.txt';

function http_req($method, $url, $cookie, $body = null, $headers = [])
{
    $ch = curl_init($url);
    $hdrs = array_merge(['Accept: application/json, text/html, */*', 'X-Requested-With: XMLHttpRequest'], $headers);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 8,
        CURLOPT_COOKIEJAR => $cookie,
        CURLOPT_COOKIEFILE => $cookie,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $hdrs,
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 60,
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $urlFinal = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    $hs = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return ['code' => $code, 'url' => $urlFinal, 'body' => substr((string)$raw, $hs)];
}

@unlink($cookie);
$candidates = [
    ['prafulsshah@yahoo.com', 'Perfect@23'],
    ['prafulsshah@yahoo.com', 'praful123'],
    ['balasai006@gmail.com', 'Perfect@23'],
];
foreach ($candidates as [$email, $pass]) {
    @unlink($cookie);
    http_req('GET', $base . '/signin', $cookie);
    $resp = http_req('POST', $base . '/signin/authenticate', $cookie, http_build_query([
        'email' => $email,
        'password' => $pass,
        'user_type' => 'User',
    ]), ['Content-Type: application/x-www-form-urlencoded']);
    $ok = $resp['code'] >= 200 && $resp['code'] < 400 && strpos($resp['url'], '/signin') === false;
    echo ($ok ? 'OK' : 'FAIL') . " {$email} code={$resp['code']} url={$resp['url']}\n";
    if ($ok) {
        $hrms = http_req('GET', $base . '/hrms/admin?user_id=177&hrms_brand_id=1', $cookie);
        echo "HRMS warm code={$hrms['code']} len=" . strlen($hrms['body']) . "\n";
        break;
    }
}
