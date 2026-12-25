# Identity reference audit

Factor `users.id` stays the numeric primary key. The only Factor schema addition is `users.grid_id` plus a unique index when the stored values allow it.

## Issuance

No registration, signup, or provisioning path generates a GRID ID. The temporary issuer class has been removed and is not in the deployment package. Synchronization reads Factor through HTTP and writes only module companion columns. Existing Factor GRID values are not overwritten.

## Factor-internal reads

`FactorUserModel`, `FactorGridIdentity`, and `FactorActorProof` read Factor's own `users` table. That stays inside Factor. `FactorActorProof::verify()` now checks the signed GRID claim against that row. Legacy three-part proofs still authenticate the numeric user.

## Module reads

Inventory no longer selects Factor's `users` table. `App\Services\ERP\ErpFactorIdentityVerifier` calls the Factor identity HTTP API. HRMS already used `FactorApiV1Client`, which now also returns `grid_id`.

## Companion columns

`GridColumnMap` is the source list. A companion is added only for a column that stores a Factor user id:

- HRMS: `hrms_users.factor_user_id`, appraisal and employee document `factor_user_id`, onboarding `main_user_id`, public form `factor_user_id`, recruitment identity link `factor_user_id`, and the message actor columns (`sender_factor_user_id`, `deleted_by_factor_user_id`, `uploaded_by_factor_user_id`, `created_by_factor_user_id`).
- Inventory: actor columns on operational tables, including employees (`factor_user_id`, `created_by`), receipts, issues, vouchers, and `inventory_stock_ledger.created_by_user_id`. Local employee primary keys are not mapped.
- Tracking: `factor_user_id` on sessions, subjects, points, heartbeats, proofs, summaries, and queue logs. Geofence `created_by_user_id` maps to `created_by_grid_id`. `main_user_id`, `erp_user_id`, `hrms_user_id`, and `employee_id` are not given a second GRID column.
- Messages: the same actor columns on `msg_*` in both `hrms_db` and `messaging_db`.

`attendance_db` is not in the map. The device writer and `attendance_events` are unchanged.

Writes through `insertRow` and `updateRows` on the HRMS, Inventory, Messaging, and Tracking base models call `GridCompanion::prepare`. A failed lookup does not clear a GRID already stored for the same numeric id. A supplied GRID that does not match Factor is rejected. Payload fields that are not GRID companions are not removed to hide a schema error.

No `INSERT INTO hrms_messages`, `inventory_employees`, `tracking_location_points`, or `msg_messages` statement was found outside those models.
