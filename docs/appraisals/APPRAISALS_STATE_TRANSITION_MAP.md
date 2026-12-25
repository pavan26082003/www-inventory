# APPRAISALS_STATE_TRANSITION_MAP

**Date:** 2026-07-21  
**Source:** `AppraisalBaseModel::appraisalStatusTransitionMap()` after Stabilization Phase 2

## Cycle (lifecycle)

| From | Allowed to |
|------|------------|
| draft | draft, published, cancelled |
| published | published, results_published, closed, cancelled, archived, *(legacy operational aliases)* |
| self_review_open *(legacy)* | self_review_open, published, manager_review_open, calibration, finalized, results_published, closed, cancelled, archived |
| manager_review_open *(legacy)* | manager_review_open, published, calibration, finalized, results_published, closed, cancelled, archived |
| calibration *(legacy)* | calibration, published, finalized, results_published, closed, cancelled, archived |
| finalized *(legacy cycle)* | finalized, published, results_published, closed, cancelled, archived |
| results_published | results_published, closed, archived |
| closed | closed, archived, published |
| cancelled | cancelled, archived |
| archived | archived |

**Writer contract:** new code writes `draft` / `published` / `results_published` / `closed` / `cancelled` / `archived` only.

## Assignment (operational)

| From | Allowed to |
|------|------------|
| not_started | not_started, self_draft, self_submitted, cancelled |
| self_draft | self_draft, self_submitted, not_started, cancelled |
| self_submitted | self_submitted, manager_draft, sent_back_to_employee, cancelled |
| sent_back_to_employee | sent_back_to_employee, self_draft, self_submitted, cancelled |
| manager_draft | manager_draft, manager_submitted, sent_back_to_employee, cancelled |
| manager_submitted | manager_submitted, hr_calibration, sent_back_to_employee, manager_draft, cancelled |
| hr_calibration | hr_calibration, finalized, manager_submitted, manager_draft, cancelled |
| finalized | finalized, published, hr_calibration, manager_draft, cancelled |
| published | published, manager_draft, self_draft |
| cancelled | cancelled |
| archived | archived |

## Review / calibration / approval_step / final_result / letter / acknowledgement / action_request

Unchanged from Phase 1 map except:

- **final_result** does **not** include `archived` (filter removed; 0 live rows).

See `AppraisalBaseModel.php` for the authoritative arrays.
