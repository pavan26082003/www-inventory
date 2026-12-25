-- OPTIONAL. Local demonstration cleanup only.
-- Do not run on production.
-- Do not drop hrms_employee_documents or hrms_employee_document_files
-- until every reader and writer, including Talent and Recruitment, has been
-- verified against Factor document APIs in the target environment.
--
-- This file intentionally contains no DROP or DELETE statements.
-- After verification, a later change can retire the unused HRMS document tables.
SELECT 'No destructive cleanup is included. HRMS document tables stay until Factor cutover is verified.' AS note;
