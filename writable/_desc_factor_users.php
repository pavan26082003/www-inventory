<?php
$f=new mysqli("127.0.0.1","root","mysql","factor_db2",3306);
$r=$f->query("DESCRIBE users");
while($row=$r->fetch_assoc()){ if(in_array($row["Field"],["id","email","password","status"],true)) echo json_encode($row)."\n"; }
