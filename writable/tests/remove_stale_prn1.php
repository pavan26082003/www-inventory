<?php
require __DIR__ . '/../../app/Config/Procurement_Native_Database.php';
$p = Config\Procurement_Native_Database::connect();
$p->query("UPDATE proc_pm_purchase_returns SET status='deleted', return_status='deleted', updated_at=NOW() WHERE id=1");
echo "Removed stale PRN id=1\n";
