-- Review-only rollback guidance.
-- No automatic DROP statements are provided because Performance records may be production evidence.
-- To roll back application code, deploy the prior changed files list.
-- If and only if every hrms_performance_* table is confirmed empty and a DBA approves removal,
-- the DBA may separately drop the 13 Performance V1 tables in reverse dependency order.
-- Never drop or modify legacy hrms_appraisal* tables.
SELECT 'NO AUTOMATIC DATABASE ROLLBACK: preserve Performance history; DBA review required.' AS instruction;
