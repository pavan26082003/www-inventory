# Recruitment Offer-to-Onboarding Changed Files

**Scope date:** 26 July 2026  
**Hash algorithm:** SHA-256  
**Root:** `C:\Program Files\Ampps\www`

The workspace has no root Git repository. The timestamped checkpoint captured the 13 initially identified active files; their exact before hashes are included below. A few existing files were later confirmed as necessary at the Employee Master, document, page-composition, and test boundaries but were not included in that initial checkpoint. Those rows are explicitly marked **baseline not captured** rather than given a guessed before hash. Every row has an exact final SHA-256.

## Product source and UI

| File | Change / scope | Before SHA-256 | Final SHA-256 |
|---|---|---|---|
| `app/Models/HRMS/Employees/EmployeeBaseModel.php` | Modified; required Employee Master boundary—accept shared HRMS connection | Baseline not captured | `24B74EB736CD0746A05EF8883AD9A67279C8D1F0BB8FBEB33552CDE5EE0D463D` |
| `app/Services/HRMS/Recruitment/OfferTemplateRenderer.php` | New; safe template fields, sanitization, rendering | New | `9AD1CC11B5C3603F29C5F69E47D6344B791FE47F0866C4BB3B950A8B95E9E821` |
| `app/Services/HRMS/Recruitment/OfferDocumentService.php` | New; contained immutable TCPDF generation/download resolution | New | `98C67833FF3F0718E99B2A9004938A3B9D700A0C366F24EAF55D37EA43D074B1` |
| `app/Services/HRMS/Employees/RecruitmentEmployeeHandoffService.php` | New; Employee Master-owned verified/idempotent conversion contract | New | `02E80129CB99932172FFFC0D38628992F364E10E2657044DB2F9130552ED104B` |
| `app/Services/HRMS/Recruitment/RecruitmentReadinessService.php` | New; centralized backend readiness rules | New | `5DE1DD452224418EBD8E5555483337A096A62E8273A44D2CE45B9A255DF3EC3A` |
| `app/Services/HRMS/Recruitment/RecruitmentOnboardingWorkflowService.php` | New; canonical idempotent handoff/onboarding/identity/conversion workflow | New | `DD1EB9307CAB5C74D1456AE1478F815C5AE94E373E0B573D626E914F642ADBD1` |
| `app/Models/HRMS/Recruitment/OfferModel.php` | Modified; brand/scope, seat locks, immutable versions, token/delivery persistence | `F99DF58E08EA3E548F41C231C92CBD187D8BE07153256A036BC1EC6F528EA2B5` | `F0E5F44027233271A42549F6A5FBCC6321EED5AB4350C5E0D59B6CD1F881251E` |
| `app/Services/HRMS/Recruitment/RecruitmentCommunicationService.php` | Modified; truthful delivery attempts, secure action link, approved content | `5CB21822609BC7E95910CDAA411249D1D6823510F5D3D41431D59EE3971315CE` | `6392B7AC63D5F7E96842E592861398A2CF86CABC8B8FEF90EB80F612C255B311` |
| `app/Services/HRMS/Recruitment/OfferWorkflowService.php` | Modified; transactional approval/version/send/response/handoff lifecycle | `9BDF50642B905416877558A1982593222ED4E7D459C45452E023FE87FACE2C53` | `8834A19A8CDF022E29AE92B5EA264B31FC7341AB240533AF8B6315CA328E46DD` |
| `app/Models/HRMS/Recruitment/RecruitmentSetupModel.php` | Modified; governed template save, preview, fields, brand validation/status preservation | `0A714685239461BB591363EAAD00A22C2679AA18F5B72C19D6970B02FB9EEE3C` | `D675515EB32F017EB5F264361628CBEC4AEB909CFA2842655F3B0A57A84E8182` |
| `API/V1/HRMS/Recruitment/SelectionOffersApiController.php` | Modified; explicit permissions and canonical offer actions | `51ED42D336DC34EE0619909075B88E9A1024E7D9C02881638FEA7E7FFDF05644` | `83008DC3EE6FC3CC7AEBC461A68AA32307CDA80F649E4575C189C060F18BFF6B` |
| `app/Services/HRMS/Recruitment/RecruitmentPermissionResolver.php` | Modified; explicit offer/onboarding/retry/waiver intents | `D5887E1C3785C55B3847CC98909EE2D96C718BC91A7ACF6A15AFCE879D124FA0` | `A2DC5DC1C52052D2AE001772032331EEF1E074CF3810AB59533E6441410F4769` |
| `API/V1/HRMS/HRMSTalentApiController.php` | Modified; legacy delegation and governed onboarding endpoints | `C2FEAD194D1CAC007E2B5FE96E7060203EC1A037D78A30F638262108B6986604` | `9F4A748CD621026E0CD96A5DC3BC2C7172E31FE0DACA763538C5C46EE4E0F106` |
| `API/V1/HRMS/Recruitment/RecruitmentPublicApiController.php` | New; secure public offer view/atomic response | New | `FA50B001CD34D126E2798D2733AB70CC246447301A20CD6041FCE3F8A31FE576` |
| `app/Views/Hrms/public/recruitment-offer-response.php` | New; responsive light/dark candidate response UI | New | `3DB243E9E442F02A562D896A66883AFDB73F28E20826F2AAA058A68D65E948FC` |
| `app/Config/HRMS_Routes.php` | Modified; governed admin/public routes and compatibility aliases | `D42C7153FF4B59D472527152BCC68E0243EBC480CAC585BB692B8CD321C2F4DA` | `ACBA6D439FEC56B0BBE5DB2C5D1F0F7C54EC009A4112B5ED55E5CD792AA506CC` |
| `app/Views/Hrms/pages/recruitment/selection/offers.php` | Modified; operational Offer Desk UI | `591CD3560C02DA3248C798D58A63432D1B928848754F6DEFFF1E8A36F27509F0` | `E6B284C3F59C7EE6D4A5D24AB70F964AD52D8D03D003D11C2014E46A76DC621D` |
| `app/Views/Hrms/pages/talent/onboarding.php` | Modified; blockers, documents, identity, acks, handovers, readiness UI | `894F8B55A247B43D2A31478B880E153A42ED58A47608D7CD979CD01EF7144995` | `FAB9D98DCE86475C2CA413CDB468F02DEC9691699E09668141E4ABCD4E68F34E` |
| `app/Models/HRMS/HRMSTalentModel.php` | Modified; authoritative onboarding reads and audited task/ack/handover behavior | `0BC5DDC2D213C5B6B1E7033014A8110C31D9E4FA67283F045BE5FF5A07B04021` | `216E8DE0B3FAACB7C75D9F8CB1D416FA9774D02315B5F0FD5582C54468DF2EC8` |
| `app/Models/HRMS/HRMSOnboardingDocumentsModel.php` | Modified; brand-owned checklist reads/attach/sync | Baseline not captured | `4F6AA55C690F1AF8368BECE6D4A4E8B63BEA24D9564FC6D9BFC9E39B889BE359` |
| `app/Controllers/HRMS/HRMSController.php` | Modified; active Recruitment page permission/composition data | `0AF7A7468E58C517DF2596D23BB2F884EEA0BE41E83D9FA100B41D411024A5BF` | `0B62F86F0C0ADF49C34000BC986D6E48758827D12A48BBB78209E2692E889E89` |
| `app/Views/Hrms/pages/index.php` | Modified; active Recruitment view registration/composition | Baseline not captured | `6A1BAFC678C82DDC8593254C300A29A4628F6B39932BEDBFF614C64790C08563` |
| `app/Views/Hrms/pages/recruitment/setup.php` | Modified; safe template preview/duplicate/merge-field/status UI | `6A7620FA0A6B63C462A75F594B8B9C34CA12031204C540E7682B931B1C0FC616` | `BAE9438DBD1CC24591AB8FD6D6359103F9BA45484679A92C2D5E9AE925CD3827` |

## Reviewed SQL — not executed

| File | Change / scope | Before | Final SHA-256 |
|---|---|---|---|
| `database/recruitment_offer_onboarding/01-precheck.sql` | New; blocking data/schema prechecks | New | `5F3FF2BB25DC9B4999ECE4A4DE183F40F275993CE0778CCE49C0E73BCF312AF4` |
| `database/recruitment_offer_onboarding/02-apply.sql` | New; governed lineage, versions, tokens, readiness and permissions | New | `45966E353553F04D516B3A2CC0C123E29760CD34EC88D7AF1932D50CA592F56E` |
| `database/recruitment_offer_onboarding/03-verify.sql` | New; post-apply invariants/exceptions | New | `06D1DDCB4DDF43177C641C9B4B13E0BC6B641FECA6C62B8C4E53F35A8F8B2D7B` |
| `database/recruitment_offer_onboarding/04-rollback.sql` | New; deliberately blocked/manual rollback review | New | `28FDBEA6BF59359DFF17FEFFD64E8DB0E506290B0533107909C1F0D065437408` |

## Test and evidence files

| File | Change / scope | Before | Final SHA-256 |
|---|---|---|---|
| `tests/recruitment/offer_onboarding/run_offer_onboarding_audit.php` | New; repeatable read-only audit harness | New | `87D62B384CF5FB0F6BDF76E8EC14E809C8D496B2CDAC1D0301DB58A3D6A2AF7E` |
| `tests/recruitment/offer_onboarding/generate_offer_pdf_fixture.php` | New; disposable immutable-PDF fixture/cleanup | New | `AB3E2B820F3DBE5590FD350E6C3012EE40D9DC7B03927A2CE254271AEEEB6139` |
| `tests/recruitment/offer_onboarding/check_inline_js.js` | New; inline JavaScript compilation check | New | `204795ADF39D37FB78D8454D9D87C2661E9AB9E5535785F8D46D6CDE56119538` |
| `docs/recruitment/evidence/pdf/immutable-offer-1.png` | New; rendered disposable offer-document evidence | New | `9168E09F0503F0697649947BF4EAAAB478F52772D7857B558173181CF61A3F2D` |
| `writable/recruitment-offer-onboarding-audit/latest.json` | New/generated; machine-readable latest read-only result | New | `20793D8815916B9A97B962365876BB22CA378A342FE3E011455C120973F8CCB7` |

## Documentation

| File | Change / scope | Before | Final SHA-256 |
|---|---|---|---|
| `docs/recruitment/RECRUITMENT_OFFER_ONBOARDING_IMPLEMENTATION.md` | New; active topology and technical workflow | New | `6195A32E75CF8B558A9DDF7429E00A6358CA322B5C60E6CB70DA241B83D8E404` |
| `docs/recruitment/RECRUITMENT_OFFER_ONBOARDING_TEST_REPORT.md` | New; automated/manual/NOT RUN results | New | `B6E40F1EF024587D4E1271B4E1DA68C421A4EBA6FD5B77A7C1B7AE8D7842F715` |
| `docs/recruitment/RECRUITMENT_OFFER_ONBOARDING_EXCEPTIONS.md` | New; data and external-owner exceptions | New | `56319EBE47B362244386FEF25C0CE92025E719CFB0300464CAA47A8BF3A5D8FB` |
| `docs/recruitment/RECRUITMENT_OFFER_ONBOARDING_CHANGED_FILES.md` | New; this manifest | New | Self hash is reported with the focused ZIP and final handoff because a file cannot contain its own stable digest |

## Operational artifacts outside the focused change set

- Safety checkpoint folder and ZIP are reported in the implementation document.
- The focused changed-files ZIP is a delivery package, not a source change; its final SHA-256 is reported in the final handoff.
- No Recruitment Hiring Request, Exit, Appraisals, Payroll, Attendance, Finance, Assets, shared authentication, or DMS source file appears in this manifest.

