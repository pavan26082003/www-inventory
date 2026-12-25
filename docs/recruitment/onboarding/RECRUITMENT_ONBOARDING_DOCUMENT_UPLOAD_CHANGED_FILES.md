# Recruitment Onboarding Document Upload — Changed Files

This is the exact file set created or modified by this task. The workspace has no Git repository metadata, so attribution is based on the pre-edit SHA-256 captured before each change and the edit operations performed in this task.

| File | Change | Scope | Reason | Before SHA-256 | After SHA-256 |
|---|---|---|---|---|---|
| `API/V1/HRMS/Recruitment/RecruitmentOnboardingApiController.php` | Modified | Recruitment product source | Advertise the explicit additive upload driver while preserving vault availability and response compatibility | `717D31E3A20B408E1E04D43910004FB0493AFB5F662E445EA3ADB0D233E3B132` | `E49C920648492F6988DCE47976D7FF1E79CFA65EE8EEFBA966AF92B19A5CC7F7` |
| `app/Models/HRMS/HRMSOnboardingDocumentsModel.php` | Modified | Recruitment onboarding product source | Expose reviewed secure-local schema availability and reuse it for local attach/read gates | `47584F1C1A2E39AFF8E235C3DF61F650C2E8705AAD50C6391BD1FDD3C0D2CCE8` | `F33DDB95040DBC8069A4EF585C61E9D3E63C79D112C75355007969838BBD5857` |
| `app/Models/HRMS/Recruitment/RecruitmentOnboardingModel.php` | Modified | Recruitment product source | Return brand-scoped required/verified/pending document statistics for the queue | `AC35B206B026D660FF4DECC2E4ACD3E89722BE490EA18847EDA395E2F35FC779` | `F17D876D6EDDA653B593E04CABB947058E5BF5F9503FEB4502631B2982392B16` |
| `app/Views/Hrms/pages/recruitment/onboarding.php` | Modified | Recruitment product UI | Use the negotiated upload driver, reset retry state, show upload busy state, correct Docs Pending, and enforce hidden locked/permission controls | `FC3927ACCFEAEFF105F05B979616F5972F8273ADEFEB548D6B1630A08741B608` | `879CC9F8C1401EA5E845756D0EAA3E23F9EF062E0F22302B03327577A5A346A7` |
| `tests/recruitment/offer_flow/manage_manual_response_browser_fixture.php` | Modified | Recruitment test support | Add accepted-offer/onboarding fixture mode, checklist guarantee, reverse-order cleanup, file containment, and residual file reporting | `2225B5726DB1F773DC14EA62D8B896096C42075DCDBC1C11777BA0E1D73CE263` | `F41A5456B28043A9555AC7091C5E7DACC8C7B3A25FE8C6FBCF1306CF693B70D7` |
| `tests/recruitment/offer_onboarding/run_offer_onboarding_audit.php` | Modified | Recruitment regression test | Add explicit upload routing, hidden-state, document-queue, and secure-local availability checks | `CF53A328F9668DEFD1E98996628ED39B96AB91153ADD8DD0DB4A5309A759CCAB` | `3AE6F2F1591AA104BF5B427CAEE8C752B4279B553746C1FC1F0D020393B61B58` |
| `tests/recruitment/recruitment_to_employee_e2e/run_recruitment_to_employee_e2e.php` | Modified | Recruitment regression test | Supply current governed offer prerequisites and include structured validation errors in harness failures | `C1BF647B0B642480E7F52BB6CC893DC392CFA13F6CCCBE40E6B99B6107B38B6D` | `416A373457AC334610E0A12AE42AF8C531DEECA849D0C36CBB40127945D71C92` |
| `docs/recruitment/onboarding/RECRUITMENT_ONBOARDING_DOCUMENT_UPLOAD_TEST_REPORT.md` | Created | Report | Record reproduction, fixes, test evidence, exceptions, cleanup, and SQL status | `NEW` | `B6570A8216E20FF9BC628371EDE91C508F47C5CE129C5959BB46EBFC31DA9125` |
| `docs/recruitment/onboarding/RECRUITMENT_ONBOARDING_DOCUMENT_UPLOAD_CHANGED_FILES.md` | Created | Report | Record this exact changed-file set | `NEW` | Self-referential; final SHA-256 is supplied in the task handoff |

## Scope Verification

- No Employee Master, Exit, Appraisals, Payroll, Attendance, Finance, Assets, Recruitment job/seat authority, shared authentication, DMS, route, or database SQL file was changed.
- Existing successful routes and response fields were preserved. `upload_driver` is additive.
- Database changes: none.
- Disposable database rows and owned files were removed; no product cleanup or normalization was performed.
