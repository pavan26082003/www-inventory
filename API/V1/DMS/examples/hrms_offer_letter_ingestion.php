<?php
/**
 * Example: HRMS Offer Letter → DMS ingestion (integration pattern).
 *
 * This is documentation-as-code for ERP module developers.
 * Do NOT call this file from the browser. Copy the request shape into HRMS.
 *
 * Endpoint (session-authenticated DMS user OR module integration session):
 *   POST /index.php/api/v1/dms/module-documents/save
 *   multipart/form-data
 *
 * Fields:
 *   file                  = Offer_Letter_Rahul.pdf   (actual binary)
 *   module_name           = HRMS
 *   record_type           = Employee
 *   record_no / record_id = EMP001
 *   document_type         = Offer Letter
 *   document_title        = Offer Letter - Rahul
 *   confidentiality       = Confidential
 *   brand_id / branch_id  = current company context
 *
 * Success response (no ERP Request/MIR is created merely to return the ID):
 * {
 *   "success": true,
 *   "data": {
 *     "document_id": 245,
 *     "document_no": "DMS-HRMS-...",
 *     "version": 1,
 *     "version_no": "1.0",
 *     "status": "stored",
 *     "source_module": "HRMS",
 *     ...
 *   }
 * }
 *
 * HRMS must store document_id / document_no against the employee/offer record.
 * Later preview/download: GET /index.php/api/v1/dms/documents/{id}/preview|download
 * Structured employee fields (name, dept, status) must still come from HRMS APIs — never DMS.
 */
return array(
    'integration' => 'hrms_offer_letter',
    'endpoint' => '/index.php/api/v1/dms/module-documents/save',
    'legacy_endpoint' => '/index.php/dms/module-documents/save',
    'mir_required_for_id_return' => false,
);
