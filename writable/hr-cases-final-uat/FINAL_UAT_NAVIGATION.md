# HR Cases Manual UAT — Navigation Manifest

Actual menu labels from `app/Views/Hrms/pages/index.php` (Employee Relations group).

## Menu structure (when permitted)

- **Employee Relations** (`data-group="hr-cases"`)
  - Overview → `#hr-cases-overview` / `hr-cases-overview`
  - My Cases → `#hr-cases-my`
  - Manager Concerns → `#hr-cases-manager`
  - HR Case Inbox → `#hr-cases-inbox`
  - Investigations → `#hr-cases-investigations`
  - Decisions & Actions → `#hr-cases-decisions`
  - Insights → `#hr-cases-insights`
  - Settings → `#hr-cases-settings`
  - Audit Log → `#hr-cases-audit`

Case detail work happens inside the HR Cases dashboard workspace (tabs for investigation / decision / approvals / related), not as separate top-level pages.

## Observed shell navigation (login smoke)

### HRCASE-FINAL-UAT-20260808-ce48d5-Alice
- `employee_relations`: YES
- `hr_cases_overview`: no
- `hr_cases_my`: no
- `hr_cases_manager`: no
- `hr_cases_inbox`: no
- `hr_cases_investigations`: no
- `hr_cases_decisions`: no
- `hr_cases_settings`: no
- `hr_cases_insights`: no
- `hr_cases_audit`: no
- `exit_my_exit`: no
- `requests`: YES

### HRCASE-FINAL-UAT-20260808-ce48d5-Bob
- _(login smoke not captured)_

### HRCASE-FINAL-UAT-20260808-ce48d5-Manager
- _(login smoke not captured)_

### HRCASE-FINAL-UAT-20260808-ce48d5-SubjectManager
- _(login smoke not captured)_

### HRCASE-FINAL-UAT-20260808-ce48d5-HROps
- `employee_relations`: YES
- `hr_cases_overview`: YES
- `hr_cases_my`: no
- `hr_cases_manager`: no
- `hr_cases_inbox`: no
- `hr_cases_investigations`: YES
- `hr_cases_decisions`: YES
- `hr_cases_settings`: no
- `hr_cases_insights`: no
- `hr_cases_audit`: no
- `exit_my_exit`: no
- `requests`: YES

### HRCASE-FINAL-UAT-20260808-ce48d5-Investigator
- `employee_relations`: YES
- `hr_cases_overview`: no
- `hr_cases_my`: no
- `hr_cases_manager`: no
- `hr_cases_inbox`: no
- `hr_cases_investigations`: YES
- `hr_cases_decisions`: YES
- `hr_cases_settings`: no
- `hr_cases_insights`: no
- `hr_cases_audit`: no
- `exit_my_exit`: no
- `requests`: YES

### HRCASE-FINAL-UAT-20260808-ce48d5-NormalHR
- _(login smoke not captured)_

### HRCASE-FINAL-UAT-20260808-ce48d5-ConfidentialHR
- `employee_relations`: YES
- `hr_cases_overview`: YES
- `hr_cases_my`: no
- `hr_cases_manager`: no
- `hr_cases_inbox`: no
- `hr_cases_investigations`: YES
- `hr_cases_decisions`: YES
- `hr_cases_settings`: no
- `hr_cases_insights`: no
- `hr_cases_audit`: no
- `exit_my_exit`: no
- `requests`: YES

### HRCASE-FINAL-UAT-20260808-ce48d5-Approver1
- `employee_relations`: YES
- `hr_cases_overview`: no
- `hr_cases_my`: no
- `hr_cases_manager`: no
- `hr_cases_inbox`: no
- `hr_cases_investigations`: no
- `hr_cases_decisions`: YES
- `hr_cases_settings`: no
- `hr_cases_insights`: no
- `hr_cases_audit`: no
- `exit_my_exit`: no
- `requests`: YES

### HRCASE-FINAL-UAT-20260808-ce48d5-Approver2
- _(login smoke not captured)_

### HRCASE-FINAL-UAT-20260808-ce48d5-Approver3
- _(login smoke not captured)_

### HRCASE-FINAL-UAT-20260808-ce48d5-HRAdmin
- `employee_relations`: YES
- `hr_cases_overview`: YES
- `hr_cases_my`: no
- `hr_cases_manager`: no
- `hr_cases_inbox`: no
- `hr_cases_investigations`: YES
- `hr_cases_decisions`: YES
- `hr_cases_settings`: no
- `hr_cases_insights`: no
- `hr_cases_audit`: no
- `exit_my_exit`: no
- `requests`: YES

### HRCASE-FINAL-UAT-20260808-ce48d5-NoAccess
- `employee_relations`: no
- `hr_cases_overview`: no
- `hr_cases_my`: no
- `hr_cases_manager`: no
- `hr_cases_inbox`: no
- `hr_cases_investigations`: no
- `hr_cases_decisions`: no
- `hr_cases_settings`: no
- `hr_cases_insights`: no
- `hr_cases_audit`: no
- `exit_my_exit`: no
- `requests`: YES

## Expected by role

| Persona | Expected ER nav |
| ------- | --------------- |
| Alice | My Cases (self); Requests; My Exit **hidden** until Exit exists |
| Bob | My Cases (self) limited; no ops pages |
| Manager | Manager Concerns |
| SubjectManager | Manager Concerns (but denied Case 3 as subject) |
| Investigator | Investigations / case workspace for assigned |
| HROps | Overview, Inbox, operational workspace; **no** confidential.view |
| NormalHR | Overview/ops without HC |
| ConfidentialHR | Ops + confidential cases |
| Approvers | Decisions & Actions / case approvals |
| HRAdmin | Broader ER including Settings / Insights / Audit |
| NoAccess | Employee Relations **absent** |
