# Recruitment Phase 1 — Test Report

**Harness:** `tests/recruitment/phase1/run_phase1_e2e.php`  
**Latest run:** `writable/recruitment-phase1/RP1-20260723-065205/`  
**Result:** **11 PASS / 0 FAIL**

| Case | Status | Notes |
|------|--------|-------|
| CASE 1 Within Plan / lifecycle | PASS | Plan capacity was 0 for new_position on active plan scope; full lifecycle exercised via **temporary** (does not consume permanent plan) then intake→convert |
| CASE 2 Above-plan exception | PASS | Approved with hiring_exception; Workforce Plan unchanged |
| CASE 3 Replacement | PASS | Approved against existing employee |
| CASE 4 Return for Changes | PASS | draft + returned_at; resubmit kept history |
| CASE 5 Rejection | PASS | Convert blocked |
| CASE 6 Duplicate convert | PASS | Same job reused (`already_converted`) |
| CASE 7 View-only write | PASS | `talent.view` alone cannot `hiring_requests.create` |
| CASE 8 Material job edit | PASS | Override reason path |
| CASE 9 Full capacity helper | PASS | openings=2, joining=2 → recruiting=0; offer-accept API enforcement **deferred** |
| CASE 10 Capacity double-count | PASS | Joining=1 Recruiting=1 Unallocated=1 |
| CASE 11 Converted not double-counted | PASS | Pending SQL excludes linked jobs |

## Browser / UI

| Check | Status |
|-------|--------|
| `#recruitment-hiring-jobs` embeds Requests/Jobs | PASS (paths fixed) |
| Hash rewrite headcount/hiring/jobs | NOT RUN (manual) |
| Intake drawer end-to-end in browser | NOT RUN (manual) — API/service covered |
| Dark theme / mobile polish | PARTIAL — uses existing ERP tokens; dedicated visual pass deferred |

## Manual browser checklist

1. Open `#recruitment-hiring-jobs` → all 4 tabs load without blank embeds  
2. Workforce Plan KPIs show Approved / Active / Joining / Recruiting / Unallocated  
3. Create draft → Submit → Start Review → Return → Resubmit → Approve  
4. Complete Intake → Convert once → Convert again (same job)  
5. User with only `talent.view` cannot create/approve  
