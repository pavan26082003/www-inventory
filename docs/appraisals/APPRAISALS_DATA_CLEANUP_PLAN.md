# APPRAISALS_DATA_CLEANUP_PLAN

**Run ID:** APP-E2E-20260722-093359  
**Harness:** `tests/appraisals/e2e/cleanup_run.php`  
**Manifest:** `writable/appraisals-e2e/APP-E2E-20260722-093359/manifest.json`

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

## Current mode: KEEP

This run completed with **`KEEP_TEST_RUN`**. Cleanup was **not** executed. All manifest-tracked rows remain in `hrms_db` for inspection, manual browser testing, and report verification.

---

## Manifest-only cleanup (when approved)

**Rule:** Delete **only** IDs listed in `manifest.json`. Never delete by name pattern alone.

### Command

```bash
# Dry-run (default) — prints candidate counts
php tests/appraisals/e2e/cleanup_run.php --run-id APP-E2E-20260722-093359

# Execute delete (manifest IDs only)
php tests/appraisals/e2e/cleanup_run.php --run-id APP-E2E-20260722-093359 --clean
```

### Dry-run counts (2026-07-22)

| manifest_key | Table | Candidate rows |
|--------------|-------|----------------|
| notification_ids | hrms_appraisal_notifications | 17 |
| acknowledgement_ids | hrms_appraisal_acknowledgements | 1 |
| final_result_ids | hrms_appraisal_final_results | 3 |
| calibration_adjustment_ids | hrms_appraisal_calibration_adjustments | 4 |
| calibration_ids | hrms_appraisal_calibrations | 6 |
| approval_step_ids | hrms_appraisal_approval_steps | 12 |
| recommendation_rows | hrms_appraisal_recommendations | 9 |
| review_answer_ids | hrms_appraisal_review_answers | 126 |
| review_ids | hrms_appraisal_reviews | 12 |
| assignment_ids | hrms_appraisal_assignments | 10 |
| reviewer_override_ids | hrms_appraisal_reviewer_overrides | 60 |
| cycle_ids | hrms_appraisal_cycles | 2 |
| template_question_ids | hrms_appraisal_template_questions | 14 |
| question_ids | hrms_appraisal_questions | 14 |
| template_section_ids | hrms_appraisal_template_sections | 7 |
| template_ids | hrms_appraisal_templates | 1 |
| rating_scale_ids | hrms_appraisal_rating_scales | 1 |
| weight_profile_ids | hrms_appraisal_weight_profiles | 1 |
| user_role_rows | hrms_user_roles | 63 |
| user_ids | hrms_users | 60 |
| department_ids | hrms_departments | 2 |
| **Total** | | **425** |

Post-clean probe: script checks RUN_ID-tagged name patterns for leftovers.

---

## KEEP vs CLEAN decision guide

| Situation | Action |
|-----------|--------|
| Still running manual browser E2E | **KEEP** |
| Need cycle 11 / template 10 for demos | **KEEP** |
| Local DB space / clutter | **CLEAN** manifest only (`--clean`) |
| Need pre-E2E DB state | Restore `writable/backup/appraisals-final-e2e-20260722-093359/sql/hrms_appraisal_tables_backup.sql` (full appraisal tables) |
| Old demo cycles 2–4, template 8 | **Separate owner approval** — not in this manifest |

---

## Do NOT auto-delete

- Cycles 2, 3, 4 (tagged enterprise/sample/E2E old)
- Template 8 (sample approval desk)
- Enterprise templates 5, 6, 7
- Any row not in manifest.json

See [APPRAISALS_OLD_DEMO_DATA_APPROVAL_LIST.md](./APPRAISALS_OLD_DEMO_DATA_APPROVAL_LIST.md) and [APPRAISALS_EXISTING_DATA_CLEANUP_INVENTORY.md](./APPRAISALS_EXISTING_DATA_CLEANUP_INVENTORY.md).

---

## Rollback

`writable/backup/appraisals-final-e2e-20260722-093359/ROLLBACK.md`

Prefer manifest cleanup over full SQL restore when only this run's rows should be removed.
