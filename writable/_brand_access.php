<?php
$e=new mysqli("127.0.0.1","root","mysql","erp_db",3306);
$r=$e->query("DESCRIBE erp_user_brand_access");
while($row=$r->fetch_assoc()) echo json_encode($row)."\n";
$r=$e->query("SELECT * FROM erp_user_brand_access WHERE user_id=2 LIMIT 3");
while($row=$r->fetch_assoc()) echo "BAL ".json_encode($row)."\n";
$r=$e->query("SELECT * FROM erp_user_brand_access WHERE user_id=177 LIMIT 3");
while($row=$r->fetch_assoc()) echo "PRA ".json_encode($row)."\n";
