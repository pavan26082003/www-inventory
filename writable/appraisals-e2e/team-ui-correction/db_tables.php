<?php
$m = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
if ($m->connect_error) {
    fwrite(STDERR, $m->connect_error);
    exit(1);
}
$r = $m->query("SHOW TABLES LIKE '%appraisal%'");
while ($row = $r->fetch_array()) {
    echo $row[0], PHP_EOL;
}
