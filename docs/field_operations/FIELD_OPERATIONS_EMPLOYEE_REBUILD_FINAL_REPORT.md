# Field Operations Employee Experience Rebuild — Final Report

Date: 2026-09-22  
Scope: Employee Field Operations and the minimal Tracking/manager-live integration required to show authorised employee sessions. Manager Overview, Field Work, Live Tracking, Travel & Claims, and Settings were not redesigned.

## Problems found

1. The employee UI exposed only a collapsed `Start Work` flow. It started a Tracking session and then marked the assignment as `tracking_active`; it did not distinguish travel, arrival, and actual work.
2. There was no explicit, server-validated employee Check In action.
3. A Tracking session could begin GPS before the HRMS assignment link completed, and the client could not await the first location submission.
4. Manager Field Team uses both reporting-line and assignment-manager scope, but the standalone Tracking live query used reporting-line scope only. An employee assigned to a manager without a matching Employee Master reporting-line row could therefore be absent from the manager Live Tracking map despite an active, linked session.
5. My Field Work did not surface the real lifecycle clearly enough, and its map did not show the employee's own current tracked location when present.

## Workflow before and after

Before:

`Assigned → Start Work + tracking link → tracking_active → Complete`

After:

`Assigned → optional Travel Budget → Start Travel → Travelling → Check In → At Site → Start Work → Working → Proof/Notes → Complete → policy review`

The existing manager-facing assignment status remains compatible (`tracking_active`, `submitted`, `manager_review`, etc.). The new employee milestones are stored as additive evidence in the existing assignment-day `employee_input_json` and assignment-event stream:

- `travel_started_at`
- `checked_in_at`, current tracked latitude/longitude, distance, and source
- `work_started_at`

No assignment status enum or database schema was changed.

## Implementation

### Start Travel

- Added authorised `POST .../field-operations/start-travel`.
- The server verifies assignment ownership, enabled field profile, active employee state, approval state, and permitted assignment status.
- The browser creates the existing authorised Tracking session, securely links it to the assignment, then starts GPS and attempts a first capture.
- If browser GPS is denied, unavailable, or has not arrived, travel remains active with an accurate location-pending message; no marker is fabricated.

### Check In

- Added authorised `POST .../field-operations/check-in`.
- Check In reads the latest server-stored Tracking session point rather than accepting coordinates from the browser request.
- A missing/stale location, missing configured destination when geofence is required, or an out-of-radius location is rejected with a clear validation response.
- Successful Check In persists the real evidence and records an assignment event.

### Start Work and completion

- Start Work now requires the persisted Start Travel and Check In milestones.
- If tracking is required by the active Field Operations profile, its linked session must still be active or paused.
- Completion requires actual work start; profile-required proof is checked before HRMS completion is accepted.
- Existing completion policy evaluation, review state, and Work Presence resume remain intact.

### Tracking map root cause and repair

Root cause: `tracking_live_sessions_scoped()` only loaded managed users from `hrms_employee_job_assignments`. The manager Field Team API also recognises `hrms_field_assignments.manager_user_id`, creating divergent access scopes.

Fix: the Tracking live query now adds employees with a current Field Operations assignment managed by the authenticated manager. The query stays brand-scoped, server-side, and eligibility-filtered. It does not accept browser-supplied identity, brand, or employee identifiers as authority.

The manager live payload also enriches the real persisted lifecycle (`Travelling`, `At Site`, or `Working`) when available. A session with no coordinates continues to appear as a tracking activity/session state but receives no map marker.

## Employee UI changes

- Rebuilt the desktop My Field Work selection flow as a two-panel Map | Assignments workspace with a contextual right-side assignment drawer. The former permanent third detail column has been removed.
- Selecting a real assignment opens the drawer; its close button, backdrop, and Escape key all return the user to the undisturbed map/list workspace.
- The drawer keeps the real Overview, Location, Tracking, Proof, and Notes tabs, lifecycle actions, budget action, and lifecycle progression. It adds an Action History panel only from recorded assignment events; when no events exist, it accurately says so instead of inventing activity.
- Added real Today, In Progress, Completed Today, and Upcoming counts.
- Assignment cards and detail steps now use lifecycle evidence, not a misleading generic work-start state.
- Detail actions are mutually coherent: Start Travel, then Check In, then Start Work, then proof/Complete.
- The employee map remains visible with no assignments and shows only own destinations plus own real tracked location.
- Mobile keeps the assignment-first flow and opens the dedicated detail state rather than squeezing the three-column workbench.
- My Travel & Claims remains employee-scoped and retains its distinct Travel Budget and Monthly Claims tabs. Its compact layout was balanced without changing manager Travel & Claims.

## Permissions and isolation

- Existing route guards remain authoritative: `guardEmployeeSelfService`, assignment ownership checks, manager workspace guards, and Settings guard are unchanged.
- New lifecycle actions use the same server-side assignment action guard.
- Check In uses the linked Tracking session as the evidence authority; client-submitted coordinates are not used.
- Tracking live manager scope is limited to the current brand and direct-report or assignment-manager scope, then restricted to active Field Operations profiles.

## Database changes

Database changes: none.

The existing `hrms_field_assignment_days.employee_input_json` and `hrms_field_assignment_events` support the additional lifecycle evidence without an additive migration. Existing records without the new keys are treated as legacy `tracking_active` sessions and remain usable.

## Changed files

| File | Change | Reason |
|---|---|---|
| `app/Views/Hrms/pages/field-operations-self.php` | modified | Employee lifecycle UI, first-GPS handling, own-location map marker, recovery, responsive workbench/claims refinement |
| `app/Models/HRMS/HRMSFieldOperationsModel.php` | modified | Persist/read lifecycle evidence; validate travel, check-in, work start, and completion |
| `API/V1/HRMS/HRMSFieldOperationsApiController.php` | modified | Start Travel and Check In actions/endpoints |
| `app/Config/HRMS_Routes.php` | modified | New primary and API alias lifecycle routes |
| `TrackingAssets/js/tracking-client.js` | modified | Awaitable first GPS capture while preserving existing API requests |
| `API/V1/Tracking/_bootstrap.php` | modified | Assignment-manager live scope and lifecycle enrichment |
| `app/Views/Hrms/pages/field-operations.php` | modified | Tiny live-label change to present real employee lifecycle stage |
| `tests/hrms/field_operations_employee_tracking_static_verify.php` | added/modified | Lifecycle, scope, isolation, manager-regression, and right-drawer static checks |
| `tests/hrms/field_operations_employee_self_service_static_verify.php` | modified | Verifies the legacy static third panel is absent and the selected-assignment drawer is present |
| `tests/hrms/field_operations_employee_tracking_check_inline_js.js` | added | Final employee inline JavaScript syntax check |
| `docs/field_operations/FIELD_OPERATIONS_EMPLOYEE_REBUILD_FINAL_REPORT.md` | added | This report |

## Validation results

Passed:

- PHP lint: model, controller, routes, employee view, manager view, and Tracking bootstrap.
- Employee lifecycle static suite: 15/15.
- Employee inline JavaScript syntax check.
- Existing employee self-service suite: 42/42.
- Field Operations workspace suite: 15/15.
- Routing/Overview map suite: 15/15.
- Navigation visibility suite: 13/13.
- Travel & Claims suite: 17/17 plus inline JavaScript syntax.
- Settings suite: 16/16 plus inline JavaScript syntax.
- Tracking PHP 7.4 compatibility scan: pass.
- Tracking auth chain integration test: pass. It created then removed one local test session, one point, one heartbeat, and its associated events/proofs.
- Route listing includes My Field Work, My Travel & Claims, Start Travel, and Check In.
- Right-drawer follow-up: PHP lint, inline JavaScript syntax, employee lifecycle suite 15/15, employee self-service suite 42/42, and manager workspace suite 15/15.

## Runtime limitations and manual acceptance

The installed PHP runtime is newer than PHP 7.4.33; static PHP 7.4 compatibility was checked, but exact PHP 7.4.33 execution was not available. The in-app browser was unavailable, so no browser-driven light/dark or viewport visual run was possible. Browser GPS permission cannot be truthfully automated in this environment.

Manual acceptance sequence:

1. Sign in as an enabled field employee with an assigned destination and an active manager relationship through either reporting line or assignment manager.
2. Open **My Field Work**; verify only the employee's assignments and map context appear. Select an assignment and verify the right drawer opens without replacing the map/list workspace; close it with X, the backdrop, and Escape.
3. Select an assigned task, optionally request Travel Budget, then select **Start Travel** and allow browser location.
4. Confirm the Tracking tab changes from location pending to a real last-location timestamp after GPS arrives.
5. As the assigned manager, refresh Live Tracking or Overview; verify the employee appears only after the real point is stored. With one point, a marker may appear but a route must remain unavailable; with two real points, verify the actual route.
6. Return as the employee, Check In within the configured radius, Start Work, upload required proof, add notes, and Complete.
7. Verify the manager receives the normal policy/review state and that a different employee cannot read or act on the assignment, proof, budget, claim, or tracking session.
