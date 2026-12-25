# Exit Management v2 Changed Files Manifest

Hashes are SHA-256 over the final file bytes. `NOT PRESENT` means the file was added in this slice. The workspace has no Git metadata, so the pre-change hashes for modified files are the SHA-256 baseline captured before edits. All paths are project-relative.

## Product source

| File | Change and Exit-only reason | Before SHA-256 | After SHA-256 |
|---|---|---|---|
| `app/Services/HRMS/Exit/ExitAuditService.php` | Added — immutable brand/case event writer | NOT PRESENT | `28E4FC21616E38894F1B975867E353A7C8BE65756F1CEC8066B8ABDC6DB141BC` |
| `app/Services/HRMS/Exit/ExitStateMachineService.php` | Added — sole status transition authority | NOT PRESENT | `9355C692C821253C2AFD19C8E5F461E4C9D74D83CF78054EB41977A8DE5ABCA4` |
| `app/Services/HRMS/Exit/ExitPermissionService.php` | Added — full/manager/task/self case scoping and redaction | NOT PRESENT | `E40C21CB9E06715D46F1AC226C77560ADE45FBA630BE2732FF71CFD270262CAE` |
| `app/Services/HRMS/Exit/ExitSettlementIntegrationService.php` | Added — truthful unavailable Finance/Payroll adapter | NOT PRESENT | `78A85FA90390EE3FF46B15B3C3EABD863D9B0F0401FE9A2043259603C32DC220` |
| `app/Services/HRMS/Exit/ExitReadinessService.php` | Added — server-side closure gates | NOT PRESENT | `7036DE238A57CDE85F463989ADE6EAAF3BBFBDC9F510C52C908F7E0220BDFAA8` |
| `app/Services/HRMS/Exit/ExitAccessService.php` | Added — brand-specific HRMS entitlement cutoff with evidence/compensation | NOT PRESENT | `847830BDDBA8D0C49BC4303F332A094747C381671E4F42B94240AA23FD761F1E` |
| `app/Services/HRMS/Exit/ExitOffboardingService.php` | Added — gated cutoff, Employee handoff, and completion orchestration | NOT PRESENT | `A55F97ECA619EF74AEF35EABE62A482C722CEB5371CDE3780783AA8CE15FB378` |
| `app/Services/HRMS/Exit/ExitWithdrawalService.php` | Added — governed withdrawal and safe work cancellation | NOT PRESENT | `D02D130725214E49EA88E6B48D575FDB449E21842DE40BC1B012EA01DCBB1232` |
| `app/Services/HRMS/Exit/ExitKnowledgeTransferService.php` | Added — structured KT plan/item workflow | NOT PRESENT | `1C71D289150AA36073CEC59ED2F31CCC4B7C8091ECD76087E2CAA346570690A5` |
| `app/Services/HRMS/Exit/ExitTaskService.php` | Added — normalized task scope, status, and waiver rules | NOT PRESENT | `4AB760A07B21D19403278B668092FC71284224A9BE3A2F6230042388A88DADB4` |
| `app/Services/HRMS/Exit/ExitPermissionResolver.php` | Modified — explicit v2 intents; view keys cannot mutate | `46E01BFAACD9C117248231FE374EF5BC0AA551B72EB75FEAF55EFBA128844912` | `D69AC19231B64E086A5EEAA655B17436B9CCBB929760678839D461150B63FF40` |
| `app/Services/HRMS/Employees/ExitEmployeeHandoffService.php` | Modified — outcome mapping and effective assignment closure; identity preserved | `89A393C16114546A48B3D3E55188552A01BB7314585DB6EAB6B2D75A479734F6` | `1F1F2FB0197E40D2D92731BB37D5236CF831B07A9A328B5D636C39052565747A` |
| `app/Models/HRMS/HRMSExitChecklistModel.php` | Modified — normalized tasks and locked system-task handling | `6611452E6AFE75F551C1B90B87D45939741FE56C78F6A079BA99204CC2A4E96B` | `A496A719552F9173EAFA9D29F4E5320C9744F4E02399397C4BB70D8CF08693F0` |
| `app/Models/HRMS/Exit/ExitCaseWorkspaceModel.php` | Modified — v2 workspace aggregates and role-safe data | `8FD7C132A728220ECDA24A4AF09C3150C7DC2D2A2E1E8599A6C266123D297A00` | `36AD6E35E33D422982DC85434164336081707400068C6DCDB6C3727B8668D5B8` |
| `app/Models/HRMS/Exit/ExitManagementModel.php` | Modified — scoped lists, duplicate guard, workstreams, redaction support | `5B63F67A2C3DE29B612BF398B2F229A86A0D1890E0FA867F41EE6D7049939FFC` | `96192D9AE91A29042B950F6AAD70CBC6D56D3F1E6C3DA4AC93B2A763F4D1E331` |
| `API/V1/HRMS/Exit/ExitManagementApiController.php` | Modified — canonical v2 APIs, permission guards, state authority, generic errors | `E8F2C79148ACD36456F568A318D5F09927950539E9D54A5EA0B6A7F1F5D4AC54` | `F13803967700AF5DC103083781F9D04244F2BA1F7660A9C13050E2F5BD0FC938` |
| `app/Controllers/HRMS/HRMSController.php` | Modified shared file — Exit-only page whitelist and permission map entries | `8200049D109E399DD7B7C8764DB6EB8DD63F8BACC9115FB03816A7A45B1E339A` | `56271F0D46CEDE5D129CF9ED347C9BFAF71B8DC4861B168482539AAE6666421B` |
| `app/Controllers/HRMS/HRMSBaseController.php` | Modified shared file — Exit-only partial map entries | `994E88648D850F4E485DD728DCD86202BF39AE4D34FB2C60C87B656880D9C8CD` | `420B83ACC06B6A39FC429DD418DD412F3F597946B2CA5F3D21B55B9175E5F367` |
| `app/Config/HRMS_Routes.php` | Modified shared file — canonical Exit API/page routes and compatibility redirect | `368B8102CC428148A47D70589705DE3C4355587A05FC892A24F1ACD2D81B7815` | `BAE92B8B91C7FA7AC3CBF2137BB14F234E47AF4AAB1A57C2DFC54A79AC37DAE1` |
| `HRMS_Assets/js/hrms.js` | Modified shared file — Exit-only shell hash/partial definitions and legacy alias | `9BEEA8689C0FB7250144073AE8865D768AFEFE3C1DB60808AD5A762525348380` | `1F0B22D4ED86504E1573C3222E0CF031FB14104922603DF09E88B60B64BC704B` |
| `app/Views/Hrms/pages/exit/dashboard.php` | Modified — active page-based, role-aware, tokenized Exit workspace | `BB387A8F1525F8A74567F7E3FDF2FC055865F39A3DE4378FD0BD6089A3B0CAA1` | `2877D76548F113820FFFDB042D186F916DA38C0D7276093293F5FE694A46E820` |

## Tests, SQL, and evidence

| File | Change and reason | Before SHA-256 | After SHA-256 |
|---|---|---|---|
| `tests/exit_management/run_exit_management_audit.php` | Added — disposable HRMS/ERP end-to-end harness with guaranteed cleanup | NOT PRESENT | `E89B52F78AF9EBA66CAFD0412B95F4B79AB4BCF729E5DE4E72DF35C9173114A7` |
| `database/exit_management_v2/01-precheck.sql` | Added — reviewed precheck/invariants | NOT PRESENT | `22284A175129719249E5F9CD8201124E3EBF21E5B1A44AEEDD57C6F9ABE9B3FA` |
| `database/exit_management_v2/02-apply.sql` | Added — idempotent v2 apply/migration | NOT PRESENT | `D7F3FDFFF8710203C3E26058321FFCA706D7E920F6603AD418E2AAC0BFAC6110` |
| `database/exit_management_v2/03-verify.sql` | Added — post-apply verification | NOT PRESENT | `A586CBD678D0F2A2539C99932A4A31D66C2E305AE600869C964C553A6BCE2EF7` |
| `database/exit_management_v2/04-rollback.sql` | Added — guarded reviewed rollback | NOT PRESENT | `5A1C1467CFE1B25CF81464C403ABE91456F4A04B7E9A69D68205F27DAA2F2888` |
| `writable/exit-management-audit/latest.json` | Added — final 17-pass harness evidence | NOT PRESENT | `F7339896395EBC86BC5508AF137034655A68F8CDD9ABA1411937AAA8DFFCE596` |
| `writable/backup/exit-management-v2/hrms-exit-before-v2-20260801-144500.sql` | Added — private pre-migration Exit backup; excluded from delivery ZIP because it contains local data | NOT PRESENT | `0E5C346D50121DCF9620B1C37D24185B95EC73B147746CCE9C379FE57F9D14C2` |

## Documentation

| File | Change | Before SHA-256 | After SHA-256 |
|---|---|---|---|
| `docs/exit_management/EXIT_MANAGEMENT_CURRENT_STATE_AUDIT.md` | Added | NOT PRESENT | `5BBFBE15BA027783A1CC8CF75FFAF6436D1F2FF1B9FDD9EF3124FBA0F8C2FA4F` |
| `docs/exit_management/EXIT_MANAGEMENT_DECISIONS_LOG.md` | Added | NOT PRESENT | `00CC9C66311CDB48EF07044D14112A706815E2B796CC2A064A881C68A163F590` |
| `docs/exit_management/IMPLEMENTATION_SUMMARY.md` | Added | NOT PRESENT | `129AF3708848FE40B11D7E3CBCB8EA76A87C078ECF2E5EA21BF2125B5D485FD1` |
| `docs/exit_management/DATABASE_CHANGES.md` | Added | NOT PRESENT | `F621B1670848FEE5EE3EA509AF25CEBC40307A5DB9B7FF99FB4F7FD972BF00AB` |
| `docs/exit_management/ROUTE_CHANGES.md` | Added | NOT PRESENT | `744029F0034200FB462AB82996911CA0550ED1D42190AE85DAD044C3FBB9AD7E` |
| `docs/exit_management/API_ENDPOINTS.md` | Added | NOT PRESENT | `5DD0B60B8421F8AA43067791C4DF7E3324E9B13605BF45CB5E4DE59532D43468` |
| `docs/exit_management/PERMISSIONS_MATRIX.md` | Added | NOT PRESENT | `43FC0B2779360D52A4936569DA3E7808443C653FDE1A117EDB7E8BF4782A2C59` |
| `docs/exit_management/TEST_REPORT.md` | Added | NOT PRESENT | `6B6C4E3429219B996EA7BF69E76114AFC4EFD93DE2FF82C6620BD9BFA47F2ECB` |
| `docs/exit_management/TEST_RECORD_CLEANUP_REPORT.md` | Added | NOT PRESENT | `B6D963D6314652E59B3925E3D264E4ED527190D225D8B55C3B5E238E294133EE` |
| `docs/exit_management/KNOWN_LIMITATIONS.md` | Added | NOT PRESENT | `DC482B5DE9B9D341A090DD75A3035AE81F8F76A2DED825DC72F40E4AC9AE0A06` |
| `docs/exit_management/ROLLBACK_PLAN.md` | Added | NOT PRESENT | `64F65D777A9D0220A90472B90410EBDBB379E6CC193127717203F4E84B8D18AB` |

## Manifest/package notes

This manifest is itself an added deliverable; its final SHA-256 is reported in the handoff because a file cannot contain its own final digest. The changed-files ZIP is generated after this manifest and its path, file count, byte count, and SHA-256 are also reported in the handoff. The ZIP contains only the 38 non-private files above plus this manifest; it excludes the local SQL backup and does not contain unrelated module files.

