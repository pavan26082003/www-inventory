<?php
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

$factor = @new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
if ($factor->connect_errno) {
    echo "factor_db2 connect failed: {$factor->connect_error}\n";
    exit(1);
}

$ids = array(177, 1002, 9103, 74, 9104, 2);
$idList = implode(',', array_map('intval', $ids));
$sql = "SELECT id, first_name, last_name, email, user_type, status, disable_login
 FROM users WHERE id IN ({$idList}) ORDER BY id";
$res = $factor->query($sql);
if (!$res) {
    echo "query error: {$factor->error}\n";
    exit(1);
}
while ($row = $res->fetch_assoc()) {
    echo json_encode($row) . PHP_EOL;
}
