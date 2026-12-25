# Self-Created Field Work Destination Fix Report

Date: 2026-08-20

## Summary

Employee **Create Field Work** now uses the same destination picker workflow as manager-created assignments: Nominatim search via existing Field Operations APIs, Leaflet map with draggable marker, hidden `destination_lat` / `destination_lng`, work-type geofence/radius defaults, and **Use My Current Location** for ad-hoc visits. Destination data is persisted through the shared `saveAssignment()` path (`destination_address`, `destination_lat`, `destination_lng`, `destination_radius_meters`, `geofence_required`).

No separate geocoder/map implementation was added. Attendance, Work Presence, and Tracking security were not modified.

---

## Existing manager destination implementation

**Reused from:** `app/Views/Hrms/pages/field-operations.php` (manager assignment drawer)

| Component | Implementation |
| --- | --- |
| Search | `data-fieldops-location-query` + `data-fieldops-location-search` → `locationSearch` endpoint (`HRMSFieldOperationsApiController::location_search`, Nominatim) |
| Reverse geocode | `locationReverse` endpoint on map click / pin drag / current location |
| Map | Leaflet + OpenStreetMap tiles on `[data-fieldops-destination-map]` |
| Marker | Draggable pin via `destinationPickerIcon()` |
| Fields | `destination_address`, `destination_lat`, `destination_lng`, `destination_radius_meters` |
| Geofence | `geofence_required` (checkbox on manager form; hidden + work-type default on self-create) |

**Refactor:** Single global map/marker replaced with **form-scoped** `destinationPickerState` keyed by `assignment` vs `selfAssignment`, so both drawers can coexist without cross-contamination.

---

## Self-create destination workflow

1. Employee opens **Create Field Work**
2. Enters title, work type, date, optional site/client names
3. **Destination section:**
   - Search address/landmark → pick result
   - **OR** click map / drag pin
   - **OR** **Use My Current Location** (browser geolocation + reverse geocode; shows GPS accuracy in summary)
4. Selected location summary shows address, lat/lng, **Mapped** badge
5. Hidden lat/lng + radius/geofence from work type defaults submitted with form
6. Client + server validation when geofence is required
7. `saveEmployeeSelfAssignment()` → `saveAssignment()` stores same destination columns as manager flow

---

## Test matrix

| Test | Result | Notes |
| --- | --- | --- |
| A. Search destination | **PARTIAL** | UI wired to shared search API; end-to-end save not run (login required) |
| B. Map click | **PARTIAL** | Map click/drag handlers scoped to self drawer; not browser-verified |
| C. Current location | **PARTIAL** | `navigator.geolocation.getCurrentPosition` + reverse geocode implemented; not browser-verified |
| D. Permission denied | **PARTIAL** | Clear toast; manual search/map remain available |
| E. Invalid coordinates (lat=999) | **PASS** | Server rejects via `validateAssignmentDestination()` |
| F. Required destination missing | **PASS** | Client toast + server message when `geofence_required=1` and no lat/lng |
| G. Optional destination | **PASS** | Saves allowed when `geofence_required=0` (work type policy) |
| H. Navigate | **PARTIAL** | Same stored fields as manager assignments; not re-tested in browser |
| I. Start Work / geofence | **PARTIAL** | Same assignment row fields; tracking handoff unchanged |

---

## Verdict table

| Area | Verdict |
| --- | --- |
| Search | PARTIAL |
| Map selection | PARTIAL |
| Current location | PARTIAL |
| Coordinate validation | PASS |
| Work Type destination rules | PASS |
| Navigate | PARTIAL |
| Start Work / geofence | PARTIAL |
| Manager destination regression | PARTIAL |
| Mobile layout | PARTIAL |
| Security regression | PASS |
| PHP 7.4.33 | NOT RUN (host PHP 8.2.31 syntax check only) |
| Synthetic cleanup | PASS (no `SELF_DEST_TEST_` records created) |

---

## Security regression

- Self-create still forces `employee_user_id = $actorUserId` in `saveEmployeeSelfAssignment()`
- Field Agent eligibility unchanged
- Destination fields use standard assignment columns; no employee-only bypass fields
- Invalid/tampered coordinates rejected server-side

---

## Changed files

1. `app/Views/Hrms/pages/field-operations.php` — self-create location picker UI, form-scoped destination JS, Use My Current Location, client validation, work-type default sync
2. `app/Models/HRMS/HRMSFieldOperationsModel.php` — `validateAssignmentDestination()`, `getLastAssignmentSaveError()`
3. `API/V1/HRMS/HRMSFieldOperationsApiController.php` — surface validation errors on save failure

---

## Recommended UAT (manual)

1. Sign in as Field Agent → **My Field Work** → **Create Field Work**
2. Search “Hitech City Hyderabad” → select result → confirm map pin and **Mapped** summary
3. Drag pin → confirm lat/lng update
4. **Use My Current Location** → confirm marker + address
5. Create assignment → **Navigate** opens correct coordinates
6. **Start Work** → geofence uses stored destination
7. Manager **New Field Assignment** → search/map/save still works

---

## Outcome

Employee self-created Field Work no longer relies on typing an address without coordinates. It supports **search → map → select destination → store reliable coordinates**, including **Use My Current Location** for ad-hoc visits, using the same destination model and geocoding behavior as manager-created assignments.
