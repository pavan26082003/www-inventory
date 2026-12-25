<?php
declare(strict_types=1);

$base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hrms_umask_' . getmypid();
$broken = $base . '_0700';
$fixed = $base . '_0750';
$previous = umask(0022);
mkdir($broken, 0700);
umask(0);
mkdir($fixed, 0750);
umask($previous);
echo 'platform=' . PHP_OS . PHP_EOL;
echo '0700_with_umask_0022=' . sprintf('%04o', fileperms($broken) & 0777) . PHP_EOL;
echo '0750_with_umask_0=' . sprintf('%04o', fileperms($fixed) & 0777) . PHP_EOL;
rmdir($broken);
rmdir($fixed);
