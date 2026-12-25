# APPRAISALS_DYNAMIC_QUESTION_E2E_MATRIX

**Run ID:** APP-E2E-20260722-093359  
**Template ID:** 10  
**Cycle ID:** 11  
**Artifact:** `writable/appraisals-e2e/APP-E2E-20260722-093359/artifacts/dynamic_question_matrix.json` (28 rows; 14 unique questions listed below)

**Service PASS** = persistence verified via `TEST8.dynamic_question_matrix` (question_type + audience in DB/API).  
**Browser** = render/save/reload UI — **NOT RUN**.

| Question ID | Section | question_type | audience | Required | Employee Render | Employee Save | Manager Render | Manager Save | RF Render | Result Render | Status | Notes |
|-------------|---------|---------------|----------|----------|-----------------|---------------|----------------|--------------|-----------|---------------|--------|-------|
| 44 | Business Goals | numeric | all | Yes | NOT RUN | Service PASS | NOT RUN | Service PASS | NOT RUN | NOT RUN | Service PASS | KPI target read-only in UI — browser unchecked |
| 45 | Business Goals | kra | all | Yes | NOT RUN | Service PASS | NOT RUN | Service PASS | NOT RUN | NOT RUN | Service PASS | KRA actual + evidence flag in template |
| 38 | Core Competencies | rating_5 | all | Yes | NOT RUN | Service PASS | NOT RUN | Service PASS | NOT RUN | NOT RUN | Service PASS | Uses frozen 1–10 scale context for cycle |
| 39 | Core Competencies | rating_10 | all | Yes | NOT RUN | Service PASS | NOT RUN | Service PASS | NOT RUN | NOT RUN | Service PASS | `rating_10` type on 1–10 scale |
| 49 | Core Competencies | rating_5 | all | Yes | NOT RUN | Service PASS | NOT RUN | Service PASS | NOT RUN | NOT RUN | Service PASS | Shared rating |
| 40 | Employee Reflection | text | employee | Yes | NOT RUN | Service PASS | NOT RUN | N/A (hidden) | NOT RUN | NOT RUN | Service PASS | Employee-only short text |
| 41 | Employee Reflection | text | all | Yes | NOT RUN | Service PASS | NOT RUN | Service PASS | NOT RUN | NOT RUN | Service PASS | Shared long narrative |
| 46 | Employee Reflection | evidence | employee | Yes | NOT RUN | Service PASS | NOT RUN | N/A | NOT RUN | NOT RUN | Service PASS | Mock evidence row in TEST1; path hygiene TEST10 |
| 48 | Employee Reflection | text | employee | Yes | NOT RUN | Service PASS | NOT RUN | N/A | NOT RUN | NOT RUN | Service PASS | Employee-only note |
| 42 | Development | yes_no | all | Yes | NOT RUN | Service PASS | NOT RUN | Service PASS | NOT RUN | NOT RUN | Service PASS | |
| 43 | Development | dropdown | all | Yes | NOT RUN | Service PASS | NOT RUN | Service PASS | NOT RUN | NOT RUN | Service PASS | Options: Technical, Leadership, Process |
| 50 | Manager Assessment | manager_only | manager | Yes | N/A | N/A | NOT RUN | Service PASS | NOT RUN | NOT RUN | Service PASS | Hidden from employee self-review filter |
| 51 | Manager Assessment | hr_only | hr | Yes | N/A | N/A | N/A | N/A | NOT RUN | NOT RUN | Service PASS | Stored; not in employee/manager render filters |
| 47 | Attendance Context | attendance | employee | Yes | NOT RUN | Service PASS | NOT RUN | N/A | NOT RUN | NOT RUN | Service PASS | `attendance_explanation_required` in meta |

**Section with no questions (template structure only):** Leadership (section id 37) — 0 questions; included in 7-section template plan.

---

## Summary

| Layer | Result |
|-------|--------|
| Seed + persistence (Service→Model→DB) | **PASS** — 14 types, all audiences |
| Browser render/save/reload matrix | **NOT RUN** |
| Canonical storage | `question_type` + `audience` (`employee\|manager\|hr\|all`) — no `answer_format` / `shared` |

See [APPRAISALS_E2E_FINAL_REPORT.md](./APPRAISALS_E2E_FINAL_REPORT.md) §11.
