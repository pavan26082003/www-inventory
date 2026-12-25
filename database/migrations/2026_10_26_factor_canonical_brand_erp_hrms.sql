-- Local ERP Core then HRMS organization identity.
-- Verified map: Artic-Fox-Code -> BR26W3Z5V8AD.
-- factor_db2 is not written. Inventory is not written.
-- Historical HRMS tenant 203 stays the internal tenant key.
-- It is not factor brands.id 203.
-- METRONIX and SW-DEMO grants are removed. Their users are not moved to Artic Fox.
-- HRMS employees, attendance, payroll, and work locations are not deleted.

START TRANSACTION;

UPDATE erp_db.erp_user_brand_access
   SET brand_id = 'BR26W3Z5V8AD'
 WHERE brand_id = 'Artic-Fox-Code';

UPDATE erp_db.erp_user_module_access
   SET brand_id = 'BR26W3Z5V8AD'
 WHERE brand_id = 'Artic-Fox-Code';

UPDATE erp_db.erp_user_roles
   SET brand_id = 'BR26W3Z5V8AD'
 WHERE brand_id = 'Artic-Fox-Code';

UPDATE erp_db.erp_user_permission_overrides
   SET brand_id = 'BR26W3Z5V8AD'
 WHERE brand_id = 'Artic-Fox-Code';

UPDATE erp_db.erp_company_module_subscriptions
   SET brand_id = 'BR26W3Z5V8AD'
 WHERE brand_id = 'Artic-Fox-Code';

DELETE FROM erp_db.erp_user_brand_access
 WHERE brand_id IN ('METRONIX', 'SW-DEMO');

DELETE FROM erp_db.erp_user_module_access
 WHERE brand_id IN ('METRONIX', 'SW-DEMO');

DELETE FROM erp_db.erp_user_roles
 WHERE brand_id IN ('METRONIX', 'SW-DEMO');

DELETE FROM erp_db.erp_user_permission_overrides
 WHERE brand_id IN ('METRONIX', 'SW-DEMO');

DELETE FROM erp_db.erp_company_module_subscriptions
 WHERE brand_id IN ('METRONIX', 'SW-DEMO');

UPDATE hrms_db.hrms_erp_brand_links
   SET canonical_brand_id = 'BR26W3Z5V8AD'
 WHERE hrms_brand_id = 203
   AND canonical_brand_id = 'Artic-Fox-Code';

COMMIT;
