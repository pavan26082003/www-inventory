# Rollback — INV-CLEANSLATE-20260730-51414661

```bat
"C:\Program Files\Ampps\mysql\bin\mysql.exe" -uroot -pmysql < "C:\Program Files\Ampps\backups\inventory_clean_slate_INV-CLEANSLATE-20260730-51414661\inventory_db_20260730_084527.sql"
"C:\Program Files\Ampps\mysql\bin\mysql.exe" -uroot -pmysql erp_db < "C:\Program Files\Ampps\backups\inventory_clean_slate_INV-CLEANSLATE-20260730-51414661\erp_db_inventory_owned_20260730_084527.sql"
```

Note: erp partial dump is INSERT data only for inventory-owned rows; restore carefully if IDs collide.
