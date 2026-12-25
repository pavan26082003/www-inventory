<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
require FCPATH . 'app/Config/Inventory_Database.php';
$db = Config\Inventory_Database::connect();
$sql = file_get_contents(FCPATH . 'writable/database_patches/inventory_workflow_enhancements.sql');
if ($db->multi_query($sql)) {
    do {
        if ($result = $db->store_result()) {
            $result->free();
        }
    } while ($db->more_results() && $db->next_result());
    echo "Patch applied.\n";
} else {
    echo "Patch failed: " . $db->error . "\n";
    exit(1);
}
