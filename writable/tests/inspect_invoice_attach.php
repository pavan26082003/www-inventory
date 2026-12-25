<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Procurement_Native_Database.php';
require FCPATH . 'app/Config/ERP_Database.php';

$db = Config\Procurement_Native_Database::connect();
$r = $db->query('SHOW COLUMNS FROM proc_pm_vendor_invoices');
echo "Invoice columns with file/attach:\n";
while ($row = $r->fetch_assoc()) {
    $f = $row['Field'];
    if (preg_match('/attach|file|upload|document|path/i', $f)) {
        echo "  $f\n";
    }
}
$r2 = $db->query('SELECT * FROM proc_pm_vendor_invoices ORDER BY id DESC LIMIT 2');
echo "\nSample invoices:\n";
while ($x = $r2->fetch_assoc()) {
    echo "id={$x['id']} invoice_no={$x['invoice_no']}\n";
    foreach ($x as $k => $v) {
        if ($v !== '' && $v !== null && preg_match('/attach|file|upload|document|path/i', $k)) {
            echo "  $k = $v\n";
        }
    }
}

$erp = Config\ERP_Database::connect();
$r3 = $erp->query('SHOW COLUMNS FROM inventory_db.inventory_inbound_receiving_lines');
echo "\nReceiving lines columns:\n";
while ($row = $r3->fetch_assoc()) {
    echo "  {$row['Field']}\n";
}
