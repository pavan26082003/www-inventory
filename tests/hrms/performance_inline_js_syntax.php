<?php
$root = dirname(__DIR__, 2);
$view = file_get_contents($root . '/app/Views/Hrms/pages/performance/index.php');
if (!preg_match_all('/<script(?:\s[^>]*)?>(.*?)<\/script>/is', $view, $matches) || empty($matches[1])) {
    fwrite(STDERR, "No inline script found.\n");
    exit(1);
}
$js = implode("\n", $matches[1]);
$base = tempnam(sys_get_temp_dir(), 'pms-js-');
$tmp = $base . '.js';
@unlink($base);
file_put_contents($tmp, $js);
$out = array(); $code = 0;
exec('node --check ' . escapeshellarg($tmp) . ' 2>&1', $out, $code);
@unlink($tmp);
echo implode(PHP_EOL, $out) . (empty($out) ? '' : PHP_EOL);
echo $code === 0 ? "PASS Performance inline JavaScript syntax\n" : "FAIL Performance inline JavaScript syntax\n";
exit($code);
