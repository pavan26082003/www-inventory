<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
require FCPATH . 'app/Config/ERP_Database.php';
require FCPATH . 'app/Config/Finance_Database.php';

$erp = Config\ERP_Database::connect();
$fdb = Config\Finance_Database::connect();

echo "=== Finance MIR (procurement vendor/advance invoice) ===\n";
$r = $erp->query("SELECT id, request_id, request_key, reference_type, reference_id, request_status, brand_id, created_at
    FROM erp_module_integration_requests
    WHERE source_module='procurement' AND target_module='finance'
      AND (request_key LIKE '%invoice%' OR request_key LIKE '%advance%')
    ORDER BY id DESC LIMIT 15");
while ($x = $r->fetch_assoc()) {
    print_r($x);
}

echo "\n=== Pending finance MIRs ===\n";
$r2 = $erp->query("SELECT id, request_key, reference_type, reference_id, request_status, brand_id
    FROM erp_module_integration_requests
    WHERE target_module='finance' AND request_status IN ('pending','processing','submitted')
    ORDER BY id DESC LIMIT 20");
while ($x = $r2->fetch_assoc()) {
    print_r($x);
}

echo "\n=== proc_pm_vendor_invoices ===\n";
$pdb = new mysqli('127.0.0.1', 'root', 'mysql', 'procurement_db');
if (!$pdb->connect_errno) {
    $r3 = $pdb->query("SELECT id, invoice_no, finance_send_status, finance_payment_status, finance_integration_id, invoice_status, created_at
        FROM proc_pm_vendor_invoices WHERE status != 'deleted' ORDER BY id DESC LIMIT 10");
    while ($x = $r3->fetch_assoc()) {
        print_r($x);
    }
}

echo "\n=== finance_requests (procurement) ===\n";
$r4 = $fdb->query("SELECT id, request_code, title, request_type, request_scope, source_module, status, amount, created_at
    FROM finance_requests WHERE source_module='procurement' ORDER BY id DESC LIMIT 15");
while ($x = $r4->fetch_assoc()) {
    print_r($x);
}

echo "\n=== finance_module_bridge (vendor invoice) ===\n";
$r5 = $fdb->query("SELECT id, company_id, reference_type, reference_id, finance_request_id, status, request_type, request_no
    FROM finance_module_bridge_requests
    WHERE source_module='procurement' AND reference_type='proc_pm_vendor_invoice'
    ORDER BY id DESC LIMIT 10");
while ($x = $r5->fetch_assoc()) {
    print_r($x);
}

echo "\n=== MIR by reference_id=3 ===\n";
$r6 = $erp->query("SELECT id, target_module, request_key, request_status, brand_id, created_at FROM erp_module_integration_requests WHERE reference_type='proc_pm_vendor_invoice' AND reference_id=3");
while ($x = $r6->fetch_assoc()) {
    print_r($x);
}

echo "\n=== proc_pm_vendor_invoices columns ===\n";
$r7 = $pdb->query("SHOW COLUMNS FROM proc_pm_vendor_invoices LIKE 'finance%'");
while ($x = $r7->fetch_assoc()) {
    print_r($x);
}

echo "\n=== All MIR procurement->finance ===\n";
$r8 = $erp->query("SELECT id, request_key, reference_type, reference_id, request_status, brand_id, created_at FROM erp_module_integration_requests WHERE source_module='procurement' AND target_module='finance' ORDER BY id DESC LIMIT 20");
while ($x = $r8->fetch_assoc()) {
    print_r($x);
}

echo "\n=== bridge rows ref 3 ===\n";
$r9 = $fdb->query("SELECT id, finance_request_id, reference_type, reference_id, status, request_type FROM finance_module_bridge_requests WHERE reference_id=3 AND reference_type='proc_pm_vendor_invoice'");
while ($x = $r9->fetch_assoc()) {
    print_r($x);
}
