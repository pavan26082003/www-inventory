# APPRAISALS_OLD_DEMO_DATA_APPROVAL_LIST

**Purpose:** Owner approval gate before archive or delete of clearly tagged old demo/sample/E2E data.  
**Run ID (current):** APP-E2E-20260722-093359 — **not** on this list (manifest-managed separately).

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

## Records requiring approval

### Cycles (category C)

| ID | Code | Name | Status | Tags / rationale |
|----|------|------|--------|------------------|
| 2 | APP-CYC-ENT-E2E-TEST | Enterprise E2E Appraisal Test Cycle | results_published | Enterprise E2E test; historical workflow data |
| 3 | APP-SAMPLE-APPROVAL-DESK | Sample Approval Desk Cycle | calibration | **SAMPLE** in code/name |
| 4 | APP-CYC-ENT-E2E-TEST2 | New Test | draft | Enterprise E2E test tag |

### Templates (category C)

| ID | Code | Name | Status | Tags / rationale |
|----|------|------|--------|------------------|
| 8 | APP-TPL-APPROVAL-SAMPLE | Sample Approval Desk Template | active | **SAMPLE** — approval desk demo |

---

## Proposed action (after approval only)

| Step | Action |
|------|--------|
| 1 | Owner confirms rows are not used in active demos or UAT |
| 2 | Export dependent rows (assignments, results) for audit |
| 3 | **Archive** (preferred): set cycle/template `status=archived` if supported |
| 4 | **Delete** (if archive insufficient): delete in FK-safe order mirroring `cleanup_run.php` groups — **never** use blind `DELETE FROM hrms_appraisal_*` |

**Until approved:** **DO NOT DELETE.**

---

## Risk notes

| Risk | Detail |
|------|--------|
| Hidden dependencies | Cycles 2–4 may be linked to assignments, calibrations, or UI bookmarks |
| Sample approval desk | Template 8 + cycle 3 may be referenced in internal demo scripts |
| Enterprise fixtures confusion | Templates 5–7 are **not** on this list — keep as valid test data (category B) |
| Production misclassification | If any row above is actually production, stop and reclassify to **A** |
| No rollback without backup | Use pre-change SQL export; full backup at `writable/backup/appraisals-final-e2e-20260722-093359/sql/` covers appraisal tables snapshot |

---

## Approval record (fill in)

| Field | Value |
|-------|-------|
| Approver name | |
| Date | |
| Decision | ☐ Archive ☐ Delete ☐ Keep indefinitely |
| Notes | |

---

## Related

- [APPRAISALS_EXISTING_DATA_CLEANUP_INVENTORY.md](./APPRAISALS_EXISTING_DATA_CLEANUP_INVENTORY.md)
- [APPRAISALS_DATA_CLEANUP_PLAN.md](./APPRAISALS_DATA_CLEANUP_PLAN.md)
