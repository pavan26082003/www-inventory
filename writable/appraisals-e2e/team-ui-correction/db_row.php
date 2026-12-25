<?php
$m = new mysqli("127.0.0.1", "root", "mysql", "hrms_db");
if ($m->connect_error) { fwrite(STDERR, $m->connect_error); exit(1); }
$r = $m->query("SELECT id, status, acknowledged, published_at, locked_at, final_score FROM appraisal_results WHERE id=2");
$row = $r ? $r->fetch_assoc() : null;
echo json_encode($row, JSON_PRETTY_PRINT), PHP_EOL;
