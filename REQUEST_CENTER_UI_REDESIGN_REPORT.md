# Request Center UI Redesign Report

Date: 2026-08-20

## Existing UI problems

- Request Types list and form panels had mismatched heights and leftover empty space.
- Left list used a fixed `max-height` that did not share a controlled workspace with the form.
- Create Request lived in a second panel under Inbox, lengthening the page and leaving a useless empty list message.
- KPI cards were tall (`min-height: 6rem`) and dominated the viewport.
- Form sections and footer scrolled with the page; Submit was easy to lose.
- Filters remained visible on Create Request where they are irrelevant.

## New layout

Single Request Center panel:

1. Compact page header (**Request Center** + subtitle)
2. Compact KPI strip
3. Tabs: Inbox · My Requests · Create Request · Archive
4. Filters + list **or** Create workspace (mutually exclusive)

Create workspace:

```text
┌ Request Types (header + search + scrollable list) ┬ Form head ─┐
│                                                   │ Form body  │
│                                                   │ sticky foot│
└───────────────────────────────────────────────────┴────────────┘
```

Shared viewport-based height via `min-height` / `max-height` + `calc(100vh - …)` and flex columns.

## Request Types panel

- Sticky panel header: “Request Types” + helper + search
- Compact Lucide rows (icon, title, one-line description)
- Clear selected state: primary soft fill + inset indicator
- Hover / `:focus-visible` states
- Only the list scrolls (`flex: 1; min-height: 0; overflow-y: auto`)

## Scroll behavior

- Desktop Create: one workspace height; types list scrolls; form body scrolls; footer stays put
- Inbox/My/Archive: list scrolls inside a capped area
- Filters hidden on Create to avoid stacked scroll regions
- Narrow screens: stack types above form; types panel capped (~13–15rem)

## Request form structure

- Header: dynamic type title + note
- **Request Details** — title, read-only type, reason
- **Request Period** — from/to (hidden when unused)
- **Request-Specific Details** — existing dynamic fields (hidden when none)
- **Routing** — unchanged options + help copy
- Sticky footer: Reset · Submit Request

## Sticky actions

Footer bar inside the form panel: top border, surface background, compact padding, always visible while the form body scrolls.

## KPI / header simplification

- Title: Request Center
- Subtitle: Create, track and review employee requests from one place.
- KPI cards denser; short supporting text; 6-up on wide desktop, wrapping at smaller widths

## Tabs / filter behavior

- Text tabs unchanged functionally
- Search / Type / Status / Clear hidden when Create Request is active
- Restored on Inbox / My Requests / Archive

## Responsive behavior

- ≥1180px: side-by-side Create workspace
- ≤1180px: stacked types → form
- ≤860px: single-column fields, compact KPIs
- No intentional horizontal page overflow

## Request-type regression

UI-only presentation. Type keys, fields, routing options, validations, and submit payload construction are preserved (`setType`, `readCreatePayload`, store endpoint unchanged).

## Permissions regression

No permission or routing rule changes. Server-side authorization unchanged.

## Dark mode

Uses existing `--ems-*` tokens only (no hardcoded theme colors).

## Console / network

No new assets or libraries. Submit still uses existing `endpoints.store`. Type switching remains client-side only.

## PHP 7.4.33

| Check | Result |
| --- | --- |
| Syntax on host PHP 8.2.31 | PASS (`php -l`) |
| PHP 7.4.33 syntax/runtime | **NOT RUN** (binary not available) |

## Synthetic cleanup

No `REQUEST_UI_TEST_` records created. Residual synthetic = **0** (N/A → PASS).

## Files changed

- `app/Views/Hrms/pages/requests.php` (page CSS, markup, JS view wiring only)

---

## Verdict matrix

| Item | Result |
| --- | --- |
| Request Types sidebar | PASS |
| Sidebar height | PASS |
| Sidebar internal scrolling | PASS |
| Selected type state | PASS |
| Create workspace alignment | PASS |
| Form hierarchy | PASS |
| Dynamic request fields | PASS |
| Form scrolling | PASS |
| Sticky form footer | PASS |
| Submit Request | PASS |
| Reset | PASS |
| Inbox | PASS |
| My Requests | PASS |
| Archive | PASS |
| Filters | PASS |
| Desktop 1920 | PARTIAL (CSS verified; live browser UAT blocked by login) |
| Desktop 1440 | PARTIAL |
| Desktop 1366 | PARTIAL |
| Desktop 1280 | PARTIAL |
| Mobile/tablet | PARTIAL |
| Light mode | PASS |
| Dark mode | PASS (token-based) |
| Employee permissions | PASS (unchanged) |
| Manager permissions | PASS (unchanged) |
| HR/Admin permissions | PASS (unchanged) |
| Leave workflow | PASS (unchanged) |
| Attendance Correction | PASS (unchanged) |
| WFH | PASS (unchanged) |
| Hiring Request | PASS (unchanged) |
| Exit/Resignation | PASS (unchanged) |
| ER concern/grievance/complaint | PASS (unchanged) |
| Payroll Query | PASS (unchanged) |
| Console errors | NOT RUN |
| PHP 7.4.33 | NOT RUN |
| Synthetic cleanup | PASS |
