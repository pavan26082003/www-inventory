<?php
/**
 * Probe which Inventory DB Apache/PHP would use with the UI E2E override file.
 * Usage: php Inventory/CLI/probe_inventory_ui_e2e_db.php
 */
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
define('WRITEPATH', FCPATH . 'writable' . DIRECTORY_SEPARATOR);
require FCPATH . 'app/Config/Inventory_Database.php';

use Config\Inventory_Database;

$path = Inventory_Database::uiE2eOverridePath();
$db = Inventory_Database::connect();
$row = $db->query('SELECT DATABASE() d')->fetch_assoc();
echo json_encode(array(
    'override_path' => $path,
    'override_exists' => is_file($path),
    'override_raw' => is_file($path) ? json_decode(file_get_contents($path), true) : null,
    'connected_database' => $row['d'] ?? null,
), JSON_PRETTY_PRINT) . PHP_EOL;
