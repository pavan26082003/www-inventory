<?php
$j=json_decode(file_get_contents("C:/Program Files/Ampps/www/writable/exit-management-ui-uat/latest.json"),true);
foreach($j["results"] as $r){ if(strpos($r["case"],"HR_LIST")!==false || strpos($r["case"],"MANAGER_RESUME")!==false){ echo json_encode($r,JSON_PRETTY_PRINT)."\n"; } }
