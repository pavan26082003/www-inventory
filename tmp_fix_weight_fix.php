<?php
$files = glob(__DIR__ . '/app/Views/Hrms/pages/appraisals/*.php');
foreach ($files as $f) {
    $c = file_get_contents($f);
    $n = preg_replace('/font-weight:\s*(650|700|720|750)/', 'font-weight:600', $c);
    if ($n !== $c) {
        file_put_contents($f, $n);
        echo 'updated ' . basename($f) . PHP_EOL;
    }
}
echo "done\n";
