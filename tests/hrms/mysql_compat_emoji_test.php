<?php
require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';
Config\HRMS_Database::close();
$db = Config\HRMS_Database::connect();
$r = $db->query("SELECT CHAR_LENGTH('emoji test 🎉') AS len, CHARSET('emoji test 🎉') AS cs, COLLATION('emoji test 🎉') AS coll");
print_r($r->fetch_assoc());
