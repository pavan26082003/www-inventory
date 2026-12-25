# APPRAISALS_ROLE_E2E_MATRIX

**Run ID:** APP-E2E-20260722-093359  
**Brand:** 1 Artic Fox  
**Environment:**

```
Environment verified:
LOCAL / DEVELOPMENT

Hostname: DESKTOP-RS4BIDG
Database: hrms_db
Base URL: http://localhost/
```

**Legend:** Service = CLI harness (`run_final_e2e.php`). Browser = manual UI / Playwright — **NOT RUN** this pass.

---

## Personas

| Key | User ID | Display | Dept | Role keys | Appraisals perms |
|-----|---------|---------|------|-----------|------------------|
| ADMIN / MGMT | 1 | Praful Shah | — | admin | Full (publish, lock, mgmt approve) |
| MGR | 3 | Harish Kumar | — | manager | Team reviews, send-back |
| HR | 41 | Balaji Kumar | — | hr | Calibration, results, publish |
| EMP | 256 | E2E EMP | 38 | employee | Self-review, own results |
| EMPMGR | 257 | E2E EMPMGR | 38 | employee, manager | Self + team (scoped) |
| DEPT | 258 | E2E DEPT | 38 | employee, admin | Department approval |
| NOPERRM | 259 | E2E NOPERRM | 38 | viewer | **None** (`appraisals.*` absent) |
| WF1–WF6 | 260–265 | E2E WF1–6 | 38 | employee | Workflow subjects |

---

## Scenario matrix

| Scenario | EMP / WF | MGR (3) | DEPT (258) | HR (41) | MGMT (1) | NOPERRM (259) | Service | Browser |
|----------|----------|---------|------------|---------|----------|---------------|---------|---------|
| **TEST1** Happy path (A1 → result 4, score 81, grade A, locked) | WF1 self submit | Manager submit | Dept approve | Calibrate + adjust | Mgmt approve | N/A | **PASS** | NOT RUN |
| **TEST1** Publish / ack / lock | WF1 sees result after publish | — | — | — | Publish + lock | N/A | **PASS** | NOT RUN |
| **TEST2** Manager return → employee | Answers preserved, re-edit | Send-back | — | — | — | N/A | **PASS** | NOT RUN |
| **TEST3** Dept return → employee | Reopens self | Must re-review after resubmit | Return employee | — | — | N/A | **PASS** | NOT RUN |
| **TEST4** Dept return → manager | Stays submitted | Manager draft reopen | Return manager | — | — | N/A | **PASS** | NOT RUN |
| **TEST5** Mgmt return → HR calibration | — | — | — | Re-finalize cal | Return to cal | N/A | **PASS** | NOT RUN |
| **TEST6** Bulk publish partial | — | — | — | — | Bulk publish (1 ok, 3 fail) | N/A | **PASS** | NOT RUN |
| **TEST7** Cross-employee result block | Cannot read A1 result | — | — | — | — | N/A | **PASS** | NOT RUN |
| **TEST7** Employee cannot publish/calibrate | Blocked | — | — | — | — | N/A | **PASS** | NOT RUN |
| **TEST7** NOPERRM `my_appraisal_data` | — | — | — | — | — | Expected **403** | Context only | NOT RUN |
| **TEST8** Question persistence all types | Save/load via service | Manager answers via service | — | — | — | N/A | **PASS** | NOT RUN |
| **TEST9** Rating scale max=10 frozen | Detail max=10 | — | — | — | — | N/A | **PASS** | NOT RUN |
| **TEST10** Evidence path hygiene | No raw paths in API JSON | — | — | — | — | N/A | **PASS** | NOT RUN |
| Dashboard → workspace access | Own assignment only | Team queue scoped | RF dept queue | RF cal / results | RF mgmt / publish | No appraisals UI | N/A | NOT RUN |
| Setup wizard Step 3 perf (50 users) | N/A | N/A | N/A | N/A | N/A | N/A | **PASS** (13.2 ms preview) | NOT RUN |

---

## Workspace expectations (browser checklist)

| Role | Expected workspaces | Must NOT access (without extra perms) |
|------|---------------------|----------------------------------------|
| EMP / WF | Dashboard, My Appraisal | Setup, Team queue (others), RF publish |
| EMPMGR | + Team Appraisals (reviewer-scoped) | Others' My Result |
| MGR | Dashboard, Team | HR publish unless granted |
| DEPT | RF queue (department stage) | Calibration edit unless granted |
| HR | Setup (as permitted), RF cal/results | Others' My Result (own-scoped forced) |
| MGMT | RF mgmt approve / return | Self-edit unless permitted |
| ADMIN | Permission-driven | — |
| NOPERRM | HRMS shell only | All appraisals endpoints → **403** |

---

## Notes

- Service tests use synthetic permission contexts (`ctxEmployee`, `ctxManager`, etc.) matching production permission keys.
- Browser matrix must use real logins with session cookies — not executed in this run.
- See [APPRAISALS_E2E_FINAL_REPORT.md](./APPRAISALS_E2E_FINAL_REPORT.md) §20 for full manual checklist.
