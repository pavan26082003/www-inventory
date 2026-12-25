# Recruitment Phase 1 — Remaining

## Intentionally deferred

- Candidate Pipeline / Interviews / Offers / Careers redesign
- Offer-acceptance hard gate against remaining recruiting seats (helpers exist; Offer APIs untouched)
- Employee Referrals / Talent Pool / Agency / Campaigns UI (hooks only — no fake buttons)
- Full Talent controller split into `API/V1/HRMS/Recruitment/*ApiController`
- Seed of every `recruitment.*` permission into all HR roles (compat with `talent.*` + `recruitment.manage` remains)
- Internal notification emails for return/approve (timeline audit only in Phase 1)
- Partial split conversion (1 request → N jobs)
- Dropping `required_headcount` column
- Browser automation pack for Hiring & Jobs SPA

## Remaining risks

1. **Zero unallocated capacity** on the sole active plan scope — new_position within-plan creates need exception or temporary/replacement paths until plan is increased via explicit `applyPlanIncrease`.
2. **Legacy `hired_count` vs accepted offers** may still diverge historically; seat helper uses max(hired, joined-from-offers) then allocates joining/recruiting without double count.
3. **Root `Views/Hrms` duplicates** still exist; ensure runtime continues to serve `app/Views` only.
4. **Scope mode `own`** filters list/mutation for non-reviewers; department-wide manager scope is not fully modeled beyond own + all.
5. Job openings UI “Add Job” must always hit unplanned endpoint — verify any remaining client paths.

## Later Recruitment phases

1. Candidate Pipeline workspace consolidation  
2. Selection & Offers workspace  
3. Recruitment Setup (templates, scorecards, workflows)  
4. Automated scheduled plan/exception analytics  
5. Full permission catalog migration UI for `recruitment.*` keys  
