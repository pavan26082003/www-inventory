# HR Cases Manual UAT — Access Guide

**Prefix:** `HRCASE-MANUAL-UAT-20260808-`
**Login URL:** `http://localhost/index.php/signin`
**HRMS Admin:** `http://localhost/index.php/hrms/admin`
**Shared temporary password (all login-enabled personas):** `ManualUat!Hr08`

> Local manual testing only. Do not use these credentials outside this environment.

| Persona | Display name | Email | Factor ID | HRMS ID | Brand | Purpose |
| ------- | ------------ | ----- | --------- | ------- | ----- | ------- |
| Employee / complainant | HRCASE-MANUAL-UAT-20260808-Alice | `hrcase_manual_uat_20260808_alice@example.test` | 9271 | 1174 | 1 | Grievance intake, resignation intake, toxic-colleague complainant, employee-visible checks |
| Employee / subject | HRCASE-MANUAL-UAT-20260808-Bob | `hrcase_manual_uat_20260808_bob@example.test` | 9272 | 1175 | 1 | Workplace conflict / misconduct subject; response testing |
| Reporting Manager | HRCASE-MANUAL-UAT-20260808-Manager | `hrcase_manual_uat_20260808_manager@example.test` | 9273 | 1176 | 1 | Manager concerns, reporting scope, Exit manager review |
| Manager-as-subject | HRCASE-MANUAL-UAT-20260808-SubjectManager | `hrcase_manual_uat_20260808_subject_manager@example.test` | 9274 | 1177 | 1 | Complaint against manager; must NOT see own subject case via hierarchy |
| HR Ops | HRCASE-MANUAL-UAT-20260808-HROps | `hrcase_manual_uat_20260808_hr_ops@example.test` | 9275 | 1178 | 1 | Intake, triage, assignment, operational handling (no HC permission) |
| HR Investigator | HRCASE-MANUAL-UAT-20260808-Investigator | `hrcase_manual_uat_20260808_investigator@example.test` | 9276 | 1179 | 1 | Assigned investigation, evidence, statements, findings, recommendation |
| Normal HR (no confidential) | HRCASE-MANUAL-UAT-20260808-NormalHR | `hrcase_manual_uat_20260808_normal_hr@example.test` | 9277 | 1180 | 1 | Verify highly confidential cases are hidden/denied |
| Confidential HR | HRCASE-MANUAL-UAT-20260808-ConfidentialHR | `hrcase_manual_uat_20260808_confidential_hr@example.test` | 9278 | 1181 | 1 | Restricted / highly confidential case access |
| HR Approver Level 1 | HRCASE-MANUAL-UAT-20260808-Approver1 | `hrcase_manual_uat_20260808_approver1@example.test` | 9279 | 1182 | 1 | Sequential approval Level 1 |
| HR Approver Level 2 | HRCASE-MANUAL-UAT-20260808-Approver2 | `hrcase_manual_uat_20260808_approver2@example.test` | 9280 | 1183 | 1 | Sequential approval Level 2 |
| HR Approver Level 3 | HRCASE-MANUAL-UAT-20260808-Approver3 | `hrcase_manual_uat_20260808_approver3@example.test` | 9281 | 1184 | 1 | Sequential approval Level 3 |
| HR Admin | HRCASE-MANUAL-UAT-20260808-HRAdmin | `hrcase_manual_uat_20260808_hr_admin@example.test` | 9282 | 1185 | 1 | Administrative visibility, settings/insights/audit |
| No-access user | HRCASE-MANUAL-UAT-20260808-NoAccess | `hrcase_manual_uat_20260808_no_access@example.test` | 9283 | 1186 | 1 | HR Cases nav absent; direct URL/API denied |
| Absconding subject (no login required) | HRCASE-MANUAL-UAT-20260808-AbscondingEmployee | _(no login)_ | — | 1187 | 1 | Subject of absconding investigation |
| Multi-subject A | HRCASE-MANUAL-UAT-20260808-MultiSubjectA | _(no login)_ | — | 1188 | 1 | KNOWN_LIMITATION_DEMO subject A |
| Multi-subject B | HRCASE-MANUAL-UAT-20260808-MultiSubjectB | _(no login)_ | — | 1189 | 1 | KNOWN_LIMITATION_DEMO subject B |
| Highly confidential subject | HRCASE-MANUAL-UAT-20260808-HCSubject | _(no login)_ | — | 1190 | 1 | Subject of harassment HC case |

## Permission summary

### HRCASE-MANUAL-UAT-20260808-Alice
- Perms: `requests.create`, `requests.view`, `hr_cases.self.create`, `hr_cases.self.view`, `exit.self.view`
- ERP HRMS access_level: `viewer`

### HRCASE-MANUAL-UAT-20260808-Bob
- Perms: `hr_cases.self.view`, `requests.view`
- ERP HRMS access_level: `viewer`

### HRCASE-MANUAL-UAT-20260808-Manager
- Perms: `hr_cases.manager.create`, `hr_cases.manager.view`, `requests.create`, `requests.view`, `exit.manager.view`, `exit.manager.review`, `exit.self.view`
- ERP HRMS access_level: `manager`

### HRCASE-MANUAL-UAT-20260808-SubjectManager
- Perms: `hr_cases.manager.create`, `hr_cases.manager.view`, `requests.create`, `requests.view`, `exit.manager.view`, `exit.manager.review`
- ERP HRMS access_level: `manager`

### HRCASE-MANUAL-UAT-20260808-HROps
- Perms: `requests.manage`, `requests.view`, `hr_cases.view`, `hr_cases.triage`, `hr_cases.assign`, `hr_cases.investigate`, `hr_cases.evidence.manage`, `hr_cases.findings.manage`, `hr_cases.decide`, `hr_cases.exit_referral`, `hr_cases.pip_referral`, `exit.intake.convert`, `exit.cases.create`, `exit.cases.view`, `exit.cases.approve`, `exit.workbench.view`
- ERP HRMS access_level: `manager`

### HRCASE-MANUAL-UAT-20260808-Investigator
- Perms: `hr_cases.view`, `hr_cases.investigate`, `hr_cases.evidence.manage`, `hr_cases.findings.manage`, `hr_cases.decide`
- ERP HRMS access_level: `manager`

### HRCASE-MANUAL-UAT-20260808-NormalHR
- Perms: `hr_cases.view`, `hr_cases.triage`, `hr_cases.investigate`, `hr_cases.decide`
- ERP HRMS access_level: `manager`

### HRCASE-MANUAL-UAT-20260808-ConfidentialHR
- Perms: `hr_cases.view`, `hr_cases.triage`, `hr_cases.assign`, `hr_cases.investigate`, `hr_cases.confidential.view`, `hr_cases.evidence.manage`, `hr_cases.findings.manage`, `hr_cases.decide`
- ERP HRMS access_level: `manager`

### HRCASE-MANUAL-UAT-20260808-Approver1
- Perms: `hr_cases.view`, `hr_cases.approve`, `hr_cases.confidential.view`
- ERP HRMS access_level: `manager`

### HRCASE-MANUAL-UAT-20260808-Approver2
- Perms: `hr_cases.view`, `hr_cases.approve`, `hr_cases.confidential.view`
- ERP HRMS access_level: `manager`

### HRCASE-MANUAL-UAT-20260808-Approver3
- Perms: `hr_cases.view`, `hr_cases.approve`, `hr_cases.confidential.view`
- ERP HRMS access_level: `manager`

### HRCASE-MANUAL-UAT-20260808-HRAdmin
- Perms: `hr_cases.manage`, `requests.manage`, `exit.manage`, `exit.intake.convert`
- ERP HRMS access_level: `admin`

### HRCASE-MANUAL-UAT-20260808-NoAccess
- Perms: `(none)`
- ERP HRMS access_level: `viewer`

## Org
- Temporary department: `HRCASE-MANUAL-UAT-20260808-Test Department` (id 73)
- Manager: HRCASE-MANUAL-UAT-20260808-Manager
- Members: Alice, Bob, Manager
- Real department manager overrides: **none**
