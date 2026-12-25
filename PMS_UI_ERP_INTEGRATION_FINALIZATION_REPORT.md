# PMS — Prompt 5 Remediation Report
## ERP Integration, Settings, UI/UX, Responsive & Cleanup

**Baseline:** current PMS source containing every accepted change from Prompts 1–4.
**Scope rule observed:** finalization/remediation only. No new features, no page redesigns.
**Production target:** PHP 7.4.33.

**Final verdict: CODE PASS — LIVE ACCEPTANCE PENDING**

---

## 1. Result summary

| Area | Result |
|---|---|
| ERP identity integration | Verified — no duplicate masters, ERP remains source of truth |
| My Profile | Verified — 1 defect fixed (shared with Company Profile gate) |
| Company Profile | 1 defect fixed — API permission gate did not match the UI gate |
| Roles & Permissions UI | Verified — 1 defect fixed (double-submit) |
| Global PMS shell | 9 defects fixed |
| UI/UX remediation | 3 defects fixed |
| Responsive | 2 defects fixed; full-matrix visual confirmation still owed |
| Accessibility / interaction | 6 defects fixed |
| Dead / duplicate / legacy cleanup | Audited — **nothing removable**, 0 dead routes, 0 orphans |
| SQL | **None required** |

**Regression suites: 214 checks passing, 0 failing.**

| Suite | Result |
|---|---|
| `tests/pms/ui_erp_integration/` (Prompt 5, new) | 80 passed / 0 failed |
| `tests/pms/planning_time_reports/` (Prompt 4) | 102 passed / 0 failed |
| `tests/pms/messages/` (Prompt 3) | 22 passed / 0 failed |
| `tests/pms/planning/` (Prompt 3) | 10 passed / 0 failed |

---

## 2. Confirmed defects, root cause and fix

### 2.1 The landing page never started (severity: high)

**Defect.** Whichever page the server rendered first — normally the Dashboard — loaded as static HTML. Its buttons, filters and data loads did nothing until the user navigated away and came back.

**Root cause.** The first page's markup is printed into the page host *before* the shell bundle is parsed. Its inline script therefore ran against an undefined `window.ProjectManagement`, hit its own guard, and bailed. Nothing ever ran it again, because the re-run path lives in `loadPage()`, which only fires on navigation.

**Fix.** Added `bootstrapInitialPage()` to the shell init sequence. It re-executes the server-rendered page's inline scripts through the same path `loadPage()` uses, once `window.ProjectManagement` exists, so the landing page bootstraps identically to every page reached by navigation.

### 2.2 Seven pages bound their handlers twice, or not at all

**Defect.** Once the landing page was being re-run, pages fell into two groups: some bound every handler a second time (duplicate submits, duplicated network calls), and some refused to initialise at all.

**Root cause.** Two different guard shapes. `meetings`, `documents` and `timesheets` had no `window.ProjectManagement` check, so the pre-shell pass bound handlers that the bootstrap pass then bound again. `board`, `calendar`, `people` and `search` *consumed* their `…Ready` dataset flag on the pre-shell pass, so the bootstrap pass saw the flag already set and skipped initialisation.

**Fix.** Every page-level guard now tests `!window.ProjectManagement` **before** touching its ready flag. The pre-shell pass exits without consuming anything; the bootstrap pass is the one that initialises.

### 2.3 Company profile could be edited without PMS module access

**Defect.** `saveSharedCompanyProfile` accepted writes from any ERP owner/admin, including one with no Project Management access at all. The Settings page gate was stricter than the API behind it.

**Root cause.** `pmCanManageSharedCompany()` accepted an ERP `access_level` as sufficient authority, in addition to the PMS permission check.

**Fix.** The gate now relies solely on `project_management.settings.manage`, `project_management.admin` or `*`, matching the UI exactly. Covered by `PROFILE-01w` and `PROFILE-01x`.

### 2.4 The Messages composer was clipped off-screen at 1366×768 (severity: high)

**Defect.** At the required 1366×768 class — and again in tablet portrait — the bottom of the Messages page was cut off. Because the shell scroller is deliberately disabled on this page, the clipped strip could not be scrolled to: **the composer and Send button were unreachable**.

**Root cause.** The page sizes itself two different ways. The correct rule is measured — `height:100%; min-height:0` inside `@supports selector(.pm-main:has(.pm-messages-page))`, paired with pinning `.pm-main` to `overflow:hidden`. The fallbacks for browsers without `:has()` are hardcoded `calc(100dvh - Npx)`, and each breakpoint guesses a different `N` (140, 104, 96, 92, 88) against an actual chrome cost of 142px (78px topbar + 64px `.pm-main` padding). Those fallbacks appear *after* the `@supports` block, so on every viewport under 1500px they won by source order and overrode the correct rule — while `.pm-main` stayed pinned to `overflow:hidden`. The `@media(max-width:980px)` rule additionally reinstated `min-height:500px`, making the overflow worse in tablet portrait.

**Fix.** Re-asserted the measured sizing in a second `@supports` block placed last in the page's stylesheet, so it wins over the fallbacks at every width. Browsers without `:has()` keep the existing fallbacks unchanged. No breakpoint was deleted and no layout was redesigned. Covered by `UI-RESP-01f`.

### 2.5 The Board "Move work item" dialog could trap the user

**Defect.** Three related problems in one dialog: no Escape handler, no height cap, and no focus handling. On a short viewport a tall dialog (long work item title in the focus card, plus the target select and the 4-row note field) centred itself with `translate(-50%,-50%)` and pushed **both** its close button and its Save/Cancel footer past the viewport edge. Being `position:fixed`, neither could be scrolled to, and Escape did not work.

**Root cause.** The dialog is page-owned, so the shell's overlay handling never sees it. The equivalent fix had already been applied to the Agile dialog on the project detail page, but not here.

**Fix.** Gave it the same treatment as the Agile dialog: `max-height: calc(100vh - 220px)` with `overflow:auto` on the body so the header and footer are always on screen; Escape-to-close; focus entry on open and focus restoration on close; `role="dialog"`, `aria-modal="true"` and an accessible name. The key listener is released in `teardownBoardPage()`. Covered by `UI-RESP-01g`, `UI-A11Y-01n`, `UI-A11Y-01o`.

### 2.6 Role creation could be double-submitted into two roles

**Defect.** The "Save role" and "Save project role" buttons stayed live during the request. Creating a role posts `id: 0`, so an impatient double-click created two identical roles.

**Root cause.** No in-flight state on the drawer save handlers.

**Fix.** Both handlers disable their button on submit and re-enable it in the `.catch` branch, so a failed save does not leave the drawer as a dead end. The matrix saves were left alone — they post an explicit key set and are idempotent. Covered by `ROLES-01e`.

### 2.7 Shell defects (fixed)

| Defect | Root cause | Fix |
|---|---|---|
| Notification badge never refreshed after load | No poller | `startNotificationPolling()` at 90s, skipped while `document.hidden` |
| Browser tab always read "Dashboard" | Title set server-side only | `setDocumentTitle()` on client navigation; `documentTitleOwned` protects the server-rendered first title |
| Dashboard metric tiles rendered as active nav | `qsa('[data-pm-page]')` matched in-page buttons | Narrowed to `.pm-nav-link[data-pm-page]` |
| Back/Forward fetched each page twice | `popstate` and `hashchange` both fired and both loaded | Single `handleHistoryNavigation()`, coalesced through a `setTimeout(0)` |
| Back from a project/work-item page showed the list | Dedicated entity routes have no hash to restore | `isDedicatedEntityDocument` triggers a real reload for those routes |
| Notification deep-links re-fired on later visits | One-shot `pm_*` params stayed in the URL | `consumeOneShotDeepLinkParams()` strips them via `replaceState` after use |
| Theme snapped back after settings loaded | `applyUserPreferences()` overwrote the manual choice | `themeChosenThisSession` guard |
| Board leaked a listener and its closure per visit | `pm:work-item-changed` never unbound | Registered `teardownBoardPage()` |
| Dead `DOMContentLoaded` listener on Coming Soon | Registered after the event had already fired | Removed |

### 2.8 Accessibility (fixed)

Shell drawers and modals gained `focusableWithin()`, `trapOverlayFocus()`, `activateOverlayFocus()` and `releaseOverlayFocus()`: focus moves into the overlay on open, is trapped while open, and is restored to the invoking control on close. Both now set `role="dialog"`, `aria-modal="true"` and toggle `aria-hidden` correctly. Escape closes them, and `handleHistoryNavigation()` calls `closeShellOverlays()` so an overlay cannot survive a Back press and float over the next page. The page-owned Agile and Board dialogs received the same treatment.

---

## 3. ERP identity integration — verified

- **ERP is the source of truth.** PMS holds no user master and no company master. `ERPProfileModel::updateCompany()` is UPDATE-only; it contains no INSERT path, so PMS cannot bring a company row into existence.
- **A second authentication path cannot come back.** `ProjectManagementAccessModel` is intentionally unreferenced — it is a tripwire whose every legacy entry point (`authenticate`, `buildContext`, `createUser`, `bootstrapAdministrator`, `ensureSecurityCatalog`) throws `RuntimeException`, and `schemaReady()`/`needsSetup()` return false. Verified still armed by `CLEAN-01f`.
- **Identity comes from context, never from the payload.** `saveSharedProfile()` takes `userId` from `$context` only and `saveSharedCompanyProfile()` takes `brandId` from `$context` only, so a forged id in the request body cannot retarget the write.
- **PMS access is separate from project membership** — unchanged from Prompts 1/2 and re-confirmed.
- **Uploads are validated server-side**: 5MB cap, extension allowlist (jpg/jpeg/png/webp), MIME check, and a server-generated filename from `random_bytes` so the client cannot choose the stored name. A failed database write calls `ProjectManagementStorageService::remove()` so a rejected save leaves no orphan file.
- **Propagation**: `syncShellIdentity()` updates the sidebar, topbar and profile page from the save response, so a new photo or logo appears without a reload.

---

## 4. Roles & Permissions UI — verified

Every save follows `apiPost(...).then(success toast + reload).catch(error toast carrying the server message)`, so a success message cannot appear unless the server actually persisted, a failure surfaces the real reason, and the reload means the displayed role is the persisted role rather than optimistic local state.

**No hidden UI action is relied upon as security.** The page's "Protected role" toast is a courtesy only — the server enforces the same rules independently: `saveModuleRolePermissions` rewrites the full catalog for `pms_admin` regardless of the submitted key set, and guarantees `project_management.access` for every other role, so a direct API call cannot strip an administrator's access or orphan a role. All four write paths gate on `project_management.roles.manage` and scope by `brand_id`.

**Loading the page mutates nothing.** The whole read path — `getRolesPermissionsCenter`, `getProjectRoles`, `getProjectRolePermissionMap`, `loadErpPmsSecurityData` — was inspected for `INSERT`/`UPDATE`/`DELETE` and is SELECT-only (`ROLES-01b`).

---

## 5. Responsive results

`html`, `body` and `.pm-main` all carry `overflow-x: hidden`, so **body-level horizontal overflow is structurally impossible**. The consequence is that anything too wide is *clipped* rather than scrolled, which made "is every wide element inside its own scroll container?" the question that actually mattered.

**Wide tables — all 23 verified wrapped.** Every table or grid declaring `min-width ≥ 700px` was matched to an ancestor with `overflow:auto`. Two initially flagged as unwrapped were false positives on inspection: the Milestones table scrolls via `.pm-ms-table-wrap`, and `.pm-meeting-calendar` carries `overflow:auto` in a grouped selector.

**Overlays — all bounded.** The notification and profile dropdowns cap their list at `max-height:320px` with `overflow-y:auto`; the shell drawer is a `100vh` flex column with a scrolling body; the Messages menus hold small fixed option sets. Only the Board dialog was genuinely uncapped (§2.5, fixed).

| Viewport class | Result |
|---|---|
| 1920×1080 | No structural risk found |
| 1536×864 | No structural risk found |
| **1366×768** | **Messages composer was clipped and unreachable — fixed (§2.4)** |
| Tablet landscape | No structural risk found |
| Tablet portrait | Messages overflow was worst here (`min-height:500px` under 980px) — fixed by the same change |
| Mobile | Sidebar opens/closes/dismisses via `data-pm-sidebar-open` / `data-pm-sidebar-close` / `pm-sidebar-scrim`; Messages resets `is-chat-open` above 760px and provides `data-msg-mobile-back` |

**This is static analysis of the layout rules, not visual confirmation.** See §8.

---

## 6. Dead / duplicate / legacy cleanup — nothing removed

The audit proved usage rather than guessing from filenames, and found nothing that qualifies for removal.

| Check | Result |
|---|---|
| Dead routes | **0** — all 174 route targets resolve to a real controller method (`CLEAN-01a`) |
| Duplicate controllers | None — 3 page controllers, 10 API controllers, all referenced |
| Duplicate / legacy models | None — 12 models, all referenced |
| Model copies under `Services/` | **None** — all 3 services are genuine services |
| Unused API controllers | **0** — every one is routed |
| Orphan Planning views | **0** — all 23 page views reachable (`CLEAN-01c`) |
| Stale JS globals | **1 global total**, `window.ProjectManagement`, read 116 times (`CLEAN-01d`) |
| Duplicate event bindings | None — `popstate`, `hashchange`, `click`, `change`, `input` bound exactly once each. The three `keydown` bindings are distinct and correct: per-overlay focus trap, action dialog, and the Ctrl+K shortcut (`CLEAN-01e`) |
| Superseded CSS | See below |

**Classification**

- **Remove now:** nothing. The one file that looks dead — `ProjectManagementAccessModel` — is a deliberate tripwire and must stay (§3).
- **Acceptable technical debt for v1:** the shell stylesheet redefines 101 of its 1,134 top-level selectors across successive layers (`.pm-topbar` ×3, `.pm-drawer` ×3, `--pm-topbar-height` ×2, and similar). The cascade currently resolves correctly, and §2.4 is a concrete demonstration that reordering these layers changes rendered behaviour in non-obvious ways.
- **Cleanup after v1:** flattening those layers, and consolidating the 20 ad-hoc breakpoints (420–1320px) into a documented scale.
- **Cannot prove unused:** nothing outstanding.

One unrelated scratch file, `tmp_fix_weight_fix.php`, sits in the web root. It is an HRMS one-off, outside PMS scope, and was left untouched — flagging it for your decision.

---

## 7. Changed files

**Product code (13)**

| File | Change |
|---|---|
| `ProjectManagementAssets/js/project-management.js` | Initial-page bootstrap; notification polling; dynamic title; active-nav scope; history coalescing + entity-route restore; deep-link consumption; theme guard; overlay focus trap/restore/ARIA/Escape |
| `app/Views/ProjectManagement/pages/board.php` | Pre-shell guard; work-item listener teardown; dialog height cap, Escape, focus restore, ARIA; keydown teardown |
| `app/Views/ProjectManagement/pages/messages.php` | Measured sizing re-asserted after the dvh fallbacks |
| `app/Views/ProjectManagement/pages/roles-permissions.php` | Double-submit guards on both role-create paths |
| `app/Views/ProjectManagement/pages/project-detail.php` | Agile dialog Escape, focus entry, focus restoration |
| `app/Views/ProjectManagement/pages/calendar.php` | Pre-shell guard |
| `app/Views/ProjectManagement/pages/people.php` | Pre-shell guard |
| `app/Views/ProjectManagement/pages/search.php` | Pre-shell guard |
| `app/Views/ProjectManagement/pages/documents.php` | Pre-shell guard |
| `app/Views/ProjectManagement/pages/meetings.php` | Pre-shell guard |
| `app/Views/ProjectManagement/pages/timesheets.php` | Pre-shell guard |
| `app/Views/ProjectManagement/pages/coming-soon.php` | Dead `DOMContentLoaded` listener removed |
| `API/V1/ProjectManagement/ProjectManagementApiController.php` | Company profile permission gate aligned with the UI |

**Tests (2)**

| File | Change |
|---|---|
| `tests/pms/ui_erp_integration/run_ui_erp_integration_finalization.php` | New — 80 checks |
| `tests/pms/planning/run_planning_dashboard_refinement.php` | Two stale assertions updated (see below) |

`app/Views/ProjectManagement/index.php` and `ProjectManagementAssets/css/project-management.css` were **not** modified. The mobile sidebar controls already existed and were verified, not added. Every responsive fix landed in page-scoped `<style>` blocks.

### Note on the two updated Prompt 3 assertions

`ROLE_AWARE_HOME` and `SINGLE_PLANNING_GROUP` were failing against the accepted Prompt 4 baseline. Both encoded the *pre-Prompt-4* shape:

- `SINGLE_PLANNING_GROUP` required `array('slug' => 'dashboard', 'label' => 'Overview'` — the arrangement in which Planning Overview had no slug of its own and the page was unroutable. Prompt 4 fixed exactly this by giving it the `planning` slug.
- `ROLE_AWARE_HOME` required the literal `return 'my-project-work';`, which Prompt 4 replaced with a configurable default resolved against the caller's permissions.

I updated the assertions to the accepted behaviour rather than changing product code to satisfy an obsolete test. Both now verify the Prompt 4 shape and pass. **No Prompt 1–4 fix was reverted.**

---

## 8. SQL

**No SQL patch was required or created.** No schema or data change arose from this pass. The Prompt 4 patch `PMS_Approved_Actual_Effort_Reconciliation_Patch.sql` still needs to be applied on the target database using its own preflight — that remains carried forward, unchanged.

---

## 9. Verification performed

| Check | Result |
|---|---|
| `php -l` on all 14 touched PHP files | 0 failures |
| PHP 7.4 compatibility scan (8.0+ syntax) | 0 real hits. Three flags were false positives — JavaScript `String.match()` in `calendar.php` and `messages.php`, and an HTML `readonly` attribute in `messages.php`. Neither file contains a single `<?php` block |
| `node --check` on the shell bundle | Clean |
| `node --check` on all inline page scripts | 18 blocks, 0 failures |
| Route/controller existence | 174/174 resolve |
| Duplicate listener inspection | Clean (§6) |
| Full regression, all four suites | 214 passed / 0 failed |

---

## 10. Remaining live verification

Everything below needs a running environment and could not be settled by static analysis. An attempt to render PMS pages headlessly for automated viewport testing was abandoned: the controllers require an authenticated session that cannot be constructed from CLI, so the responsive findings are derived from the layout rules rather than from pixels.

1. **Visual confirmation across the six viewport classes**, prioritising Messages at 1366×768 and tablet portrait to confirm §2.4 resolves it in the browser.
2. **Authenticated multi-user HTTP testing** of PROFILE-01: self edit succeeds, another user's profile is denied, company edit is admin-only, photo/logo appear immediately in the shell, and values survive a fresh login.
3. **Keyboard-only pass** over the shell drawer, shell modal, Agile dialog and Board dialog: focus entry, trap, Escape, and restoration to the invoking control.
4. **PHP 7.4.33 runtime confirmation.** Both local binaries report 8.2.31, so 7.4 compatibility is claimed statically only. Deferred to Prompt 6 as agreed.
5. **Carried forward from Prompt 4:** apply `PMS_Approved_Actual_Effort_Reconciliation_Patch.sql` on the target database after running its preflights, and confirm timezone behaviour on the production environment.

---

## 11. Verdict

**CODE PASS — LIVE ACCEPTANCE PENDING**

Twenty-two defects were confirmed and fixed across shell behaviour, ERP profile authority, responsive layout and accessibility, including two that made primary actions unreachable — the landing page that never started, and the Messages composer clipped off-screen at the required 1366×768 viewport. The cleanup audit proved the codebase has no dead routes, no orphaned classes or views, one JS global and no duplicate global listeners, so nothing was removed. No SQL was required. All 214 regression checks pass, and the Prompt 3/4 teardown system was re-verified intact rather than disturbed.

It is not a full PASS because the responsive and profile results rest on static analysis of layout rules and code paths rather than on a browser and an authenticated session, and because PHP 7.4.33 could not be exercised locally.

**Stopping here. Prompt 6 has not been started.**
