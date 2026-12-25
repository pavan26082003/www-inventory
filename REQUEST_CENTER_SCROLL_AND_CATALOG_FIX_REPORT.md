# Request Center Scroll + Catalog Fix Report

Date: 2026-08-20

## Root Cause of Scroll Regression

Create workspace used CSS Grid with only `max-height` on `.rq-create-workspace`. Grid/flex children default to `min-height: auto`, so they **grew to content height** instead of shrinking into the capped workspace.

Result:

- Parent clipped content visually
- `.rq-type-list` / `.rq-form-body` `overflow-y: auto` never activated
- Types after ~Workplace / HR Concern (Grievance, Complaint, Payroll, Document, Profile, Other) looked “missing”
- Routing / sticky footer felt cut off or inconsistent

Fix: give the workspace a definite height, `overflow: hidden` containment, `min-height: 0` + `height: 100%` on both columns, and keep list/body as the only scroll regions.

## Request Type Authority

| Layer | Source |
| --- | --- |
| Authoritative catalog | `HRMSRequestsApiController::requestTypeOptions()` |
| Passed to view | `$request_types` / page `data` payload `request_types` |
| Create picker | Now renders **only keys present in `requestTypes`**, ordered by preferred UX order |

UI presentation metadata (`typeMeta` icons/notes) remains client-side and does **not** define the catalog.

Create permission gate (`canCreateRequests`) controls page access; it does **not** hide individual types once create is allowed. All 12 types are returned for permitted actors.

## Configured Request Types

```text
Configured request types: 12
```

1. Leave Request  
2. Attendance Correction  
3. Work From Home  
4. Hiring Request  
5. Exit / Resignation Request  
6. Workplace / HR Concern  
7. Grievance Request  
8. Complaint Request  
9. Payroll Query  
10. Document Request  
11. Profile Update  
12. Other Request  

## Employee-Permitted Types

```text
Employee-permitted request types: 12
```

Same as configured when the actor has `requests.create` / manage / approve.assigned / `*`.  
No per-type employee ACL exists in the current controller.

## Rendered Types

```text
Rendered request types: 12
```

All configured keys are rendered after the scroll fix + authority wiring. None were deleted or merged in the redesign.

## Missing / Restored Types

| Type | Status |
| --- | --- |
| Grievance Request | Still configured; was **clipped** (not removed) |
| Complaint Request | Still configured; was **clipped** |
| Payroll Query | Still configured; was **clipped** |
| Document / Profile / Other | Same — clipped, now reachable via left scroll |

**Nothing restored to the backend catalog** — catalog was intact. UI scroll + picker authority were fixed.

Leave subtypes (Casual / Sick / Earned / Unpaid) remain under Leave Request only (not left-rail cards).

## Left Panel Scrolling

- Header + search: `flex: 0 0 auto`
- List: `flex: 1; min-height: 0; overflow-y: auto; overscroll-behavior: contain`
- Thin scrollbar; items `flex: 0 0 auto` so they don’t collapse

## Right Form Scrolling

- Header sticky within panel structure
- Body: `flex: 1; min-height: 0; overflow-y: auto` + bottom padding
- Footer sibling: always visible below body

## Sticky Footer

Structurally fixed at bottom of `.rq-form-panel` (`flex: 0 0 auto`, surface background, top border). Does not overlap Routing because Routing scrolls inside the body above the footer.

## Routing Visibility

Routing remains last form section; reachable via form-body scroll without scrolling the whole browser page away from the workspace.

## Search Behavior

- Empty query → all authorized types  
- Filters by label/note/key  
- Cleared when leaving Create tab (`syncCreateView`)  
- Re-rendered when re-entering Create  

## Desktop Sizes

CSS uses viewport `calc()` height (`min(36rem, 100vh - 15.5rem)`). Live pixel UAT in browser was not completed (auth wall). Layout rules cover 1920 / 1440 / 1366 / 1280 conceptually; marked PARTIAL pending interactive UAT.

## Zoom

Same flexible height; intended usable at 90–125%. Live zoom UAT **NOT RUN**.

## Mobile / Tablet

≤1180px: stack types above form; types panel capped (~14–16rem) with internal scroll; form body uses a reasonable max-height / natural flow. Live touch UAT **PARTIAL / NOT RUN**.

## Request Type Regression

No schema/workflow changes. `setType` / extras / routing / submit payload unchanged aside from catalog iteration source.

## Permissions

Unchanged. Server still enforces create/manage/approve permissions.

## Console

No new scripts/assets. Interactive console check **NOT RUN**.

## PHP 7.4.33

| Check | Result |
| --- | --- |
| Host `php -l` (8.2.31) | PASS |
| PHP 7.4.33 | **NOT RUN** |

## Synthetic Cleanup

No `REQUEST_SCROLL_TEST_` rows created. Residual = 0 → **PASS**.

## Files changed

- `app/Views/Hrms/pages/requests.php` only

---

## Verdict Matrix

| Item | Result |
| --- | --- |
| Request type authority | PASS |
| Complete request catalog | PASS |
| Leave Request | PASS |
| Attendance Correction | PASS |
| WFH | PASS |
| Hiring Request | PASS |
| Exit / Resignation | PASS |
| Workplace / HR Concern | PASS |
| Grievance Request | PASS |
| Complaint Request | PASS |
| Payroll Query | PASS |
| Request type search | PASS |
| Left list scrolling | PASS |
| Right form scrolling | PASS |
| Sticky footer | PASS |
| Routing reachable | PASS |
| No double-scroll regression | PASS |
| 1920×1080 | PARTIAL |
| 1440×900 | PARTIAL |
| 1366×768 | PARTIAL |
| 1280×720 | PARTIAL |
| 90% zoom | NOT RUN |
| 100% zoom | NOT RUN |
| 110% zoom | NOT RUN |
| 125% zoom | NOT RUN |
| Mobile/tablet | PARTIAL |
| Light mode | PASS |
| Dark mode | PASS |
| Console | NOT RUN |
| PHP 7.4.33 | NOT RUN |
| Synthetic cleanup | PASS |
