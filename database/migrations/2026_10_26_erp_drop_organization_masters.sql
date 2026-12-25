-- Local disposable cutover. Factor factor_db2.brands and factor_db2.branches
-- remain the only company and branch masters. This file does not write to
-- factor_db2 and does not turn foreign key checks off.
--
-- Verified against Factor before this drop:
--   ERP company 1 Artic Fox / Artic-Fox-Code = Factor company 203
--   ERP company 2 SmartWorks Demo / SW-DEMO = Factor company 204
--   ERP company 3 Metronix / METRONIX = Factor company 205
-- ERP companies 8, 9 and 10 are not assigned a Factor id:
--   8 Jewellexy matches both Factor companies 184 and 202
--   9 TacentGames has no Factor company
--   10 GoldenCore has no Factor company
-- Existing erp_user_* grants already store Factor company and branch ids.
-- ERP users, roles, permissions and those grants are not deleted.

DELETE FROM erp_brand_members
WHERE brand_id IN (8, 9, 10);

DELETE FROM erp_brand_ownership_history
WHERE brand_id IN (8, 9, 10);

DROP TABLE erp_branches;
DROP TABLE erp_brands;
