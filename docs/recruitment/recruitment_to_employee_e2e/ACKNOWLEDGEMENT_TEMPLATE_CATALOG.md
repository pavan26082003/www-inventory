# Onboarding acknowledgement starter catalog

All entries are customizable HR starter templates and must be reviewed for company policy, jurisdiction, and legal suitability before production use. They are not legal advice. Brand-specific copies can be created without modifying the protected brand-0 starters.

| Order | Template key | Name | Type | Default behavior | Signature method |
|---:|---|---|---|---|---|
| 10 | `starter_code_of_conduct` | Employee Handbook and Code of Conduct Acknowledgement | code_of_conduct | Required, blocking | Witnessed acceptance |
| 20 | `starter_confidentiality_nda` | Confidentiality and Non-Disclosure Acknowledgement | confidentiality | Required, blocking | Witnessed acceptance |
| 30 | `starter_information_security` | Information Security and Acceptable Use Acknowledgement | it_access | Required, blocking | Witnessed acceptance |
| 40 | `starter_data_privacy` | Data Privacy and Personal-Data Consent | data_privacy | Required, blocking | Witnessed acceptance |
| 50 | `starter_background_verification` | Background Verification Consent | background_verification | Required, blocking | Witnessed acceptance |
| 60 | `starter_intellectual_property` | Intellectual Property and Work-Product Acknowledgement | intellectual_property | Conditional/optional, non-blocking | Witnessed acceptance |
| 70 | `starter_asset_responsibility` | Asset and Equipment Responsibility Acknowledgement | asset_handover | Conditional/optional, non-blocking | Uploaded signed file |
| 80 | `starter_it_access` | IT Access and Account Responsibility Acknowledgement | it_access | Conditional/optional, non-blocking | Portal or upload |
| 90 | `starter_remote_work` | Remote Work and Company Equipment Acknowledgement | remote_work | Conditional/optional, non-blocking | Portal or upload |
| 100 | `starter_joining_declaration` | Joining Information Declaration | document_declaration | Required, blocking | Witnessed acceptance |
| 110 | `starter_policy_statutory` | Policy and Statutory Declaration | policy | Optional, non-blocking | Candidate portal |
| 120 | `starter_emergency_contact` | Emergency Contact and Personal Details Confirmation | joining_confirmation | Optional, non-blocking | No signature required |

## Supported governance fields

The active editor and persistence layer support template name/key, type/category, description, subject, rich-text body, active/inactive status, default flag, required/optional, blocking/non-blocking, applicable employment types, applicable branch IDs, display order, version, effective date, signature method, supported merge fields, preview, and duplicate/customize workflow.

Supported signature modes are:

- `candidate_portal`: single-use candidate portal acceptance.
- `witnessed_acceptance`: HR records acceptance with the witnessing user.
- `signed_upload`: validated signed document upload.
- `portal_or_upload`: either candidate portal evidence or a signed file.
- `none`: no signature evidence required; governed status still applies.

## Snapshot and evidence rules

Each onboarding instance stores its template identity/version, rendered subject/body, merge-value JSON, applicability, signature mode, and SHA-256 content hash. Candidate tokens are hashed, expire after 72 hours, and are single-use. Acceptance evidence records signer identity, accepted timestamp, IP and user agent when available, witnessing HR user when applicable, evidence hash, and uploaded-file path/hash when applicable.

A later template edit creates/uses a later version and does not change an existing instance. A content-hash mismatch blocks readiness. Optional/non-blocking pending letters remain visible but do not prevent Employee Master handoff.

Approved merge fields include candidate/employee name, job title, department, joining date, company, current date, employment/branch context, asset list, and asset acknowledgement date. Unknown merge fields are rejected by the renderer rather than silently emitted.
