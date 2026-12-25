# APPRAISALS_DEEP_LINK_E2E_MATRIX

**Run ID:** APP-E2E-20260722-093359  
**Sources:** `HRMS_Assets/js/hrms.js` (`APPRAISAL_HASH_REWRITE`), `app/Views/Hrms/pages/appraisals/review-finalize.php`, `appraisal-dashboard.php`  
**JSON artifact:** `writable/appraisals-e2e/APP-E2E-20260722-093359/artifacts/deep_link_matrix.json`

**Auth:** Code-path mapping verified statically + harness artifact. **Browser navigation NOT RUN.**

---

## Environment

```
Environment verified:
LOCAL / DEVELOPMENT

Hostname: DESKTOP-RS4BIDG
Database: hrms_db
Base URL: http://localhost/
```

---

## Legacy hash rewrites (Review & Finalize focus)

| Legacy hash | Target workspace | Tab | workflow_stage (default) | RF behavior | Service / code | Browser |
|-------------|------------------|-----|--------------------------|-------------|----------------|---------|
| `appraisal-approval` | `#review-finalize` | `queue` | `department` | RF queue filtered to department approvals | Expected | NOT RUN |
| `appraisal-approval-desk` | `#review-finalize` | `queue` | `department` | Same as approval | Expected | NOT RUN |
| `appraisal-calibration` | `#review-finalize` | `queue` | `calibration` | RF queue filtered to calibration | Expected | NOT RUN |
| `appraisal-final-results` | `#review-finalize` | `results` | `publish` | RF results / publish stage | Expected | NOT RUN |

`review-finalize.php` (lines 63–76) sets default `$_GET['workflow_stage']` when legacy tab aliases arrive without a stage.

---

## All `APPRAISAL_HASH_REWRITE` entries

| Legacy hash | Target hash | Tab | Stage | Example URL |
|-------------|-------------|-----|-------|-------------|
| appraisal-overview | appraisal-dashboard | overview | — | `/index.php/hrms/admin#appraisal-dashboard?tab=overview` |
| appraisal-reports | appraisal-dashboard | analytics | — | `…#appraisal-dashboard?tab=analytics` |
| appraisal-self-review | my-appraisal | current | — | `…#my-appraisal?tab=current` |
| appraisal-history | my-appraisal | history | — | `…#my-appraisal?tab=history` |
| appraisal-team-reviews | team-appraisals | queue | — | `…#team-appraisals?tab=queue` |
| appraisal-cycles | appraisal-setup | cycles | — | `…#appraisal-setup?tab=cycles` |
| appraisal-form-templates | appraisal-setup | templates | — | `…#appraisal-setup?tab=templates` |
| appraisal-settings | appraisal-setup | settings | — | `…#appraisal-setup?tab=settings` |
| appraisal-approval-desk | review-finalize | queue | department | `…#review-finalize?tab=queue&workflow_stage=department` |
| appraisal-approval | review-finalize | queue | department | `…#review-finalize?tab=queue&workflow_stage=department` |
| appraisal-calibration | review-finalize | queue | calibration | `…#review-finalize?tab=queue&workflow_stage=calibration` |
| appraisal-final-results | review-finalize | results | publish | `…#review-finalize?tab=results&workflow_stage=publish` |

Session bridge: `hrms.js` stores `hrms_appraisal_pending_tab` / `hrms_appraisal_pending_stage` before hash replace.

---

## Dashboard deep links (query params)

Emitted by `appraisal-dashboard.php` via `routeAttrs()` / action buttons:

| Surface | Target route | Tab | Query params | Example (cycle 11 run) |
|---------|--------------|-----|--------------|------------------------|
| Open Current Review | my-appraisal | current | `assignment_id`, `cycle_id` | `assignment_id=74`, `cycle_id=11` |
| Open My Result | my-appraisal | result | `result_id`, `assignment_id`, `cycle_id` | `result_id=4`, `assignment_id=74` |
| Open Review Queue | team-appraisals | queue | `assignment_id`, `cycle_id` | `assignment_id=75`, `cycle_id=11` |
| RF action rows | review-finalize | queue / results | `assignment_id`, `cycle_id`, `calibration_id`, `result_id`, `workflow_stage` | `workflow_stage=department\|calibration\|publish` |

Partial fetch preserves `window.location.search` for workspace pages (`hrms.js` `partialsWithQuery`).

---

## E2E run record IDs (for manual browser tests)

| Entity | Example ID |
|--------|------------|
| cycle_id | 11 |
| assignment_id (happy path) | 74 |
| result_id (happy path) | 4 |
| calibration_id | 14–19 (see manifest) |

---

## Verification status

| Check | Result |
|-------|--------|
| Hash rewrite table matches `hrms.js` | Code audit OK |
| RF stage normalization in `review-finalize.php` | Code audit OK |
| Dashboard param wiring | Code audit OK |
| Logged-in role opens correct record | **NOT RUN** |
| Unauthorized cross-record access blocked in browser | **NOT RUN** |

See [APPRAISALS_E2E_FINAL_REPORT.md](./APPRAISALS_E2E_FINAL_REPORT.md) §14.
