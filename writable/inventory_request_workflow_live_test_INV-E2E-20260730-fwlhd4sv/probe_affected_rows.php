<?php
require __DIR__ . '/../../app/Config/Paths.php';
// minimal probe of mysqli affected_rows after prepared UPDATE
require dirname(__DIR__, 2) . '/app/Config/Inventory_Database.php';
$db = Config\Inventory_Database::connect();
$db->query('CREATE TEMPORARY TABLE _aff_probe (id INT PRIMARY KEY, v INT)');
$db->query('INSERT INTO _aff_probe VALUES (1,1)');
$stmt = $db->prepare('UPDATE _aff_probe SET v = v + 1 WHERE id = ?');
$id = 1;
$stmt->bind_param('i', $id);
$stmt->execute();
$stmtAff = $stmt->affected_rows;
$dbAffAfterExec = $db->affected_rows;
$stmt->close();
$dbAffAfterClose = $db->affected_rows;
echo json_encode(array(
    'stmt_affected_after_execute' => $stmtAff,
    'db_affected_after_execute' => $dbAffAfterExec,
    'db_affected_after_stmt_close' => $dbAffAfterClose,
), JSON_PRETTY_PRINT), PHP_EOL;
