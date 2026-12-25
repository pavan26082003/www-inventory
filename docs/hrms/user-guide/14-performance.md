# Performance

**Menu:** Performance

This is the live appraisal workflow. The older Appraisals menu and the WorkHive menu are hidden. Do not look for Appraisal Dashboard or My Appraisal in the sidebar. Appraisals are a page inside Performance.

| Screen | Who can open it | Permission idea |
|---|---|---|
| Overview | Employee, manager, HR | `performance.view`, or any team permission |
| KRAs & KPIs | Employee, manager, HR | same |
| Appraisals | Employee, manager, HR | same |
| Team Performance | Manager and HR | a team key such as `performance.team.view` |
| Workbench | Manager and HR | the same team keys |
| Settings | HR and admin | `performance.settings.manage` |

Employees have `performance.view`. Managers have view plus team, objectives, reviews, and recommendations. HR and Admin have the full set, including periods, outcomes, and settings. Payroll and Viewer do not have performance in the current matrix.

Team Performance tells an employee: “Team Performance is available to authorized managers and HR staff.”

## Overview

Your home for the cycle. Employees see notices when KPIs were returned, when KPIs are waiting on the manager, when KPIs are overdue, or when no KRAs are assigned.

Appraisal status labels you will see on the overview:

- Not launched
- Draft
- Employee review
- Manager review
- Manager completion
- HR verification
- Completed
- Finalized

## KRAs and KPIs

A manager or HR assigns KRAs and uses **Add KPI**. The employee updates progress.

KPI statuses: not started, submitted, returned, verified (verification can also be adjusted), and cancelled.

Phrases on the page:

- KPIs not configured
- Not started
- In progress
- KPI awaiting manager review
- KPI returned
- Ready for manager completion
- Completed by manager

### Employee

1. Open **KRAs & KPIs**.
2. If nothing is assigned, wait. You cannot invent KRAs for yourself. Your manager or HR assigns them.
3. Update progress. You can submit a KPI when progress is 100% and the evidence the form asks for is attached.
4. If the manager returns it, read the note, fix the evidence, and submit again.

### Manager

1. Assign KRAs and KPIs for each direct report at the start of the period.
2. When a KPI is submitted, verify it or return it.
3. When the KRA is ready, **Mark KRA Complete**.

HR can do the same work across the company, and can verify objectives.

## Appraisals

The detail flow:

1. The cycle is launched. Until then the chip says **Not launched**.
2. The employee, in employee review, chooses **Submit to Manager**.
3. The manager, in manager review, chooses **Submit Manager Review**. There is no extra “send to HR” step. HR can see the appraisal from the time it was launched.
4. Peer review does not block completion. A department head or HR can complete that section if it is still open.
5. After manager completion the stage is **HR verification** until verification is verified, then it is ready to finalize.
6. HR uses **Verify & Finalize**. Finalize needs HR verification and a valid KRA/KPI weighting snapshot.

Timeline labels: Appraisal launched, Employee submission, Manager submission, HR verification, Finalized.

## Team Performance

The manager and HR list. Row chips include **Needs follow-up**, **KPI review pending**, **Below threshold**, **Not evaluated**, and **Evaluated**. An appraisal chip shows **Not launched** when that person has no appraisal yet.

Use this list as the work queue. Open the person, clear returned or pending KPIs, then complete the manager review when the appraisal is in your stage.

## Workbench

Title: **Workbench**. “Review recommendations, decisions and execution statuses.”

Tabs: **pending**, **approved**, **returned**, **completed**.

A decision can be pending, approved, modified, returned, or rejected. Execution is not started or completed.

Recommendation types include:

- Salary Increment
- Promotion
- Promotion + Increment
- Bonus / Reward
- Role Change
- Skill Development
- Performance Improvement Plan
- Recognition
- Confirm Probation, Extend Probation, or Do Not Confirm Probation
- Contract Renewal or Non-renewal
- No Action

Approving a recommendation here records the decision. It does not by itself edit the salary structure or the designation. HR still applies a promotion or a salary change on the employee record (Change Employment, and Employee Setup → Salary Structure) when the decision says to.

## Settings

The settings nav has one item: **PMS Setup** — appraisal, weights, reviewers, and the rating scale.

Set this up before the first cycle:

1. Rating scale.
2. How much weight KRAs and KPIs carry. Finalize will refuse an appraisal that has no valid weighting snapshot.
3. Who reviews (employee, manager, and HR verification).

Other settings files exist in the product (general rules, KRA rules, recommendation rules) and are not in this nav. Use PMS Setup for the live cycle.

## Who does what in a cycle

| Step | Employee | Manager | HR |
|---|---|---|---|
| Configure the cycle | | | PMS Setup, then launch |
| Assign KRAs and KPIs | | Yes | Yes |
| Update progress and submit KPIs | Yes | | |
| Verify or return KPIs | | Yes | Yes |
| Write and submit self review | Yes | | |
| Write and submit manager review | | Yes | Can monitor |
| Verify and finalize | | | Yes |
| Decide increments and promotions | | Recommends in the workbench | Approves and then updates the employee record |
