<?php
$file = __DIR__ . '/../employee-master-ldr-v1/phase1-audit.txt';
$t = file_get_contents($file);
if (substr($t, 0, 2) === "\xFF\xFE" || substr($t, 0, 2) === "\xFE\xFF") { $t = mb_convert_encoding($t, 'UTF-8', 'UTF-16'); }
$t = str_replace("\r\n", "\n", $t);
$want = array_slice($argv, 1);
preg_match_all('/===== (\w+) =====\n(.*?)(?=\n===== |\nLDR_PHASE1_DONE)/s', $t, $m, PREG_SET_ORDER);
foreach ($m as $s) {
    if (!$want || in_array($s[1], $want, true)) { echo "### {$s[1]}\n" . trim($s[2]) . "\n\n"; }
}
