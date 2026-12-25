<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
require FCPATH . 'app/Config/ERP_Database.php';
$erp = Config\ERP_Database::connect();
$r = $erp->query("SHOW COLUMNS FROM erp_module_integration_requests LIKE 'request_status'");
print_r($r->fetch_assoc());
