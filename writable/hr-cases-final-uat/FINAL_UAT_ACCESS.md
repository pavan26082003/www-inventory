# HR Cases Manual UAT — Access Guide

**Prefix:** `HRCASE-FINAL-UAT-20260808-ce48d5-`
**Login URL:** `http://localhost/index.php/signin`
**HRMS Admin:** `http://localhost/index.php/hrms/admin`
**Shared temporary password (all login-enabled personas):** `FinalUat!Hr08`

> Local manual testing only. Do not use these credentials outside this environment.

| Persona | Display name | Email | Factor ID | HRMS ID | Brand | Purpose |
| ------- | ------------ | ----- | --------- | ------- | ----- | ------- |
| Employee / complainant | HRCASE-FINAL-UAT-20260808-ce48d5-Alice | `hrcase_final_uat_20260808_ce48d5_alice@example.test` | 9288 | 1242 | 1 | Grievance intake, resignation intake, toxic-colleague complainant, employee-visible checks |
| Employee / subject | HRCASE-FINAL-UAT-20260808-ce48d5-Bob | `hrcase_final_uat_20260808_ce48d5_bob@example.test` | 9289 | 1243 | 1 | Workplace conflict / misconduct subject; response testing |
| Reporting Manager | HRCASE-FINAL-UAT-20260808-ce48d5-Manager | `hrcase_final_uat_20260808_ce48d5_manager@example.test` | 9290 | 1244 | 1 | Manager concerns, reporting scope, Exit manager review |
| Manager-as-subject | HRCASE-FINAL-UAT-20260808-ce48d5-SubjectManager | `hrcase_final_uat_20260808_ce48d5_subject_manager@example.test` | 9291 | 1245 | 1 | Complaint against manager; must NOT see own subject case via hierarchy |
| HR Ops | HRCASE-FINAL-UAT-20260808-ce48d5-HROps | `hrcase_final_uat_20260808_ce48d5_hr_ops@example.test` | 9292 | 1246 | 1 | Intake, triage, assignment, operational handling (no HC permission) |
| HR Investigator | HRCASE-FINAL-UAT-20260808-ce48d5-Investigator | `hrcase_final_uat_20260808_ce48d5_investigator@example.test` | 9293 | 1247 | 1 | Assigned investigation, evidence, statements, findings, recommendation |
| Normal HR (no confidential) | HRCASE-FINAL-UAT-20260808-ce48d5-NormalHR | `hrcase_final_uat_20260808_ce48d5_normal_hr@example.test` | 9294 | 1248 | 1 | Verify highly confidential cases are hidden/denied |
| Confidential HR | HRCASE-FINAL-UAT-20260808-ce48d5-ConfidentialHR | `hrcase_final_uat_20260808_ce48d5_confidential_hr@example.test` | 9295 | 1249 | 1 | Restricted / highly confidential case access |
| HR Approver Level 1 | HRCASE-FINAL-UAT-20260808-ce48d5-Approver1 | `hrcase_final_uat_20260808_ce48d5_approver1@example.test` | 9296 | 1250 | 1 | Sequential approval Level 1 |
| HR Approver Level 2 | HRCASE-FINAL-UAT-20260808-ce48d5-Approver2 | `hrcase_final_uat_20260808_ce48d5_approver2@example.test` | 9297 | 1251 | 1 | Sequential approval Level 2 |
| HR Approver Level 3 | HRCASE-FINAL-UAT-20260808-ce48d5-Approver3 | `hrcase_final_uat_20260808_ce48d5_approver3@example.test` | 9298 | 1252 | 1 | Sequential approval Level 3 |
| HR Admin | HRCASE-FINAL-UAT-20260808-ce48d5-HRAdmin | `hrcase_final_uat_20260808_ce48d5_hr_admin@example.test` | 9299 | 1253 | 1 | Administrative visibility, settings/insights/audit |
| No-access user | HRCASE-FINAL-UAT-20260808-ce48d5-NoAccess | `hrcase_final_uat_20260808_ce48d5_no_access@example.test` | 9300 | 1254 | 1 | HR Cases nav absent; direct URL/API denied |
| Absconding subject (no login required) | HRCASE-FINAL-UAT-20260808-ce48d5-AbscondingEmployee | _(no login)_ | — | 1255 | 1 | Subject of absconding investigation |
| Multi-subject A | HRCASE-FINAL-UAT-20260808-ce48d5-MultiSubjectA | _(no login)_ | — | 1256 | 1 | KNOWN_LIMITATION_DEMO subject A |
| Multi-subject B | HRCASE-FINAL-UAT-20260808-ce48d5-MultiSubjectB | _(no login)_ | — | 1257 | 1 | KNOWN_LIMITATION_DEMO subject B |
| Highly confidential subject | HRCASE-FINAL-UAT-20260808-ce48d5-HCSubject | _(no login)_ | — | 1258 | 1 | Subject of harassment HC case |

## Permission summary

### HRCASE-FINAL-UAT-20260808-ce48d5-Alice
- Perms: `requests.create`, `requests.view`, `hr_cases.self.create`, `hr_cases.self.view`, `exit.self.view`
- ERP HRMS access_level: `viewer`

### HRCASE-FINAL-UAT-20260808-ce48d5-Bob
- Perms: `hr_cases.self.view`, `requests.view`
- ERP HRMS access_level: `viewer`

### HRCASE-FINAL-UAT-20260808-ce48d5-Manager
- Perms: `hr_cases.manager.create`, `hr_cases.manager.view`, `requests.create`, `requests.view`, `exit.manager.view`, `exit.manager.review`, `exit.self.view`
- ERP HRMS access_level: `manager`

### HRCASE-FINAL-UAT-20260808-ce48d5-SubjectManager
- Perms: `hr_cases.manager.create`, `hr_cases.manager.view`, `requests.create`, `requests.view`, `exit.manager.view`, `exit.manager.review`
- ERP HRMS access_level: `manager`

### HRCASE-FINAL-UAT-20260808-ce48d5-HROps
- Perms: `requests.manage`, `requests.view`, `hr_cases.view`, `hr_cases.triage`, `hr_cases.assign`, `hr_cases.investigate`, `hr_cases.evidence.manage`, `hr_cases.findings.manage`, `hr_cases.decide`, `hr_cases.exit_referral`, `hr_cases.pip_referral`, `exit.intake.convert`, `exit.cases.create`, `exit.cases.view`, `exit.cases.approve`, `exit.workbench.view`
- ERP HRMS access_level: `manager`

### HRCASE-FINAL-UAT-20260808-ce48d5-Investigator
- Perms: `hr_cases.view`, `hr_cases.investigate`, `hr_cases.evidence.manage`, `hr_cases.findings.manage`, `hr_cases.decide`
- ERP HRMS access_level: `manager`

### HRCASE-FINAL-UAT-20260808-ce48d5-NormalHR
- Perms: `hr_cases.view`, `hr_cases.triage`, `hr_cases.investigate`, `hr_cases.decide`
- ERP HRMS access_level: `manager`

### HRCASE-FINAL-UAT-20260808-ce48d5-ConfidentialHR
- Perms: `hr_cases.view`, `hr_cases.triage`, `hr_cases.assign`, `hr_cases.investigate`, `hr_cases.confidential.view`, `hr_cases.evidence.manage`, `hr_cases.findings.manage`, `hr_cases.decide`
- ERP HRMS access_level: `manager`

### HRCASE-FINAL-UAT-20260808-ce48d5-Approver1
- Perms: `hr_cases.view`, `hr_cases.approve`, `hr_cases.confidential.view`
- ERP HRMS access_level: `manager`

### HRCASE-FINAL-UAT-20260808-ce48d5-Approver2
- Perms: `hr_cases.view`, `hr_cases.approve`, `hr_cases.confidential.view`
- ERP HRMS access_level: `manager`

### HRCASE-FINAL-UAT-20260808-ce48d5-Approver3
- Perms: `hr_cases.view`, `hr_cases.approve`, `hr_cases.confidential.view`
- ERP HRMS access_level: `manager`

### HRCASE-FINAL-UAT-20260808-ce48d5-HRAdmin
- Perms: `hr_cases.manage`, `requests.manage`, `exit.manage`, `exit.intake.convert`
- ERP HRMS access_level: `admin`

### HRCASE-FINAL-UAT-20260808-ce48d5-NoAccess
- Perms: `(none)`
- ERP HRMS access_level: `viewer`

## Org
- Temporary department: `HRCASE-FINAL-UAT-20260808-ce48d5-Test Department` (id 74)
- Manager: HRCASE-FINAL-UAT-20260808-ce48d5-Manager
- Members: Alice, Bob, Manager
- Real department manager overrides: **none**
