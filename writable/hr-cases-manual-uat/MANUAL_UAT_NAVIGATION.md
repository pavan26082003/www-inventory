# HR Cases Manual UAT — Navigation Manifest

Active shell file: `app/Views/Hrms/index.php`

Updated for simplified Employee Relations navigation (5 areas).

## Menu structure (when permitted)

- **Employee Relations** (`data-group="hr-cases"`)
  - Overview → `#hr-cases-overview` (includes former Insights / Case patterns)
  - Cases → `#hr-cases-cases` (merges My Cases, Manager Concerns, HR Case Inbox)
  - Investigations → `#hr-cases-investigations`
  - Decisions & Actions → `#hr-cases-decisions`
  - Administration → `#hr-cases-administration` (Configuration + Audit tabs)

### Legacy hash compatibility

| Old hash | Maps to |
| --- | --- |
| `#hr-cases-my` | Cases · mode = self |
| `#hr-cases-manager` | Cases · mode = manager |
| `#hr-cases-inbox` | Cases · mode = intake |
| `#hr-cases-insights` | Overview · Case patterns |
| `#hr-cases-settings` | Administration · Configuration |
| `#hr-cases-audit` | Administration · Audit |

Case detail uses workspace tabs: **Summary · Investigation · Decision · Activity**.

## Employee Relations visibility rules

- **Self-only employees** (`hr_cases.self.*` only): Employee Relations is **hidden** until an employee-visible HR Case exists (reporter or affected). **Requests** remains the intake path.
- Once a self-visible case exists, they see **Cases** only (behaves as My Cases).
- Manager-only: **Cases** (manager scope).
- Investigator: **Cases** + **Investigations** (+ **Decisions** if `decide` granted).
- HR Ops: **Overview**, **Cases**, **Investigations**, **Decisions & Actions** (no Administration unless settings/audit/manage).
- Approver: primarily **Decisions & Actions** (+ **Cases** if `hr_cases.view`).
- HR Admin (`manage`): all five areas including **Administration**.
- NoAccess: Employee Relations **absent**.

## Observed shell navigation (simplified)

### Alice (no employee-visible case yet)
- `employee_relations`: **NO** (hidden until a case exists)
- `requests`: YES
- `exit_my_exit`: no

### Bob (self.view; may have case linkage)
- `employee_relations`: YES only if a self-visible case exists
- Sidebar if shown: **Cases** only

### Manager / SubjectManager
- `employee_relations`: YES
- Sidebar: **Cases**
- SubjectManager must not open ERC-2026-005145 via hierarchy

### HROps
- Overview ✅
- Cases ✅ (Needs Intake / My Work / All Permitted)
- Investigations ✅
- Decisions & Actions ✅
- Administration ❌

### Investigator
- Cases ✅
- Investigations ✅
- Decisions & Actions ✅ (has decide)
- Overview ❌ (no triage/assign/insights alone)
- Administration ❌

### NormalHR / ConfidentialHR
- Overview ✅ (triage)
- Cases ✅
- Investigations ✅
- Decisions & Actions ✅
- Administration ❌

### Approver1 / Approver2 / Approver3
- Decisions & Actions ✅
- Cases ✅ (view)
- Overview ❌
- Administration ❌

### HRAdmin
- Overview ✅
- Cases ✅
- Investigations ✅
- Decisions & Actions ✅
- Administration ✅

### NoAccess
- `employee_relations`: NO
