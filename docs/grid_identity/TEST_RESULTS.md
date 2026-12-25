# GRID migration test results

Executed on 2026-12-03 with PHP 8.2.31 and MySQL 8.0.46. PHP 7.4.33 and MySQL 5.7.44 are not installed on this machine, so those two runtime checks are not passed.

## Executed and passed

`tests/grid_identity_dual_test.php`: 21 passed, 0 failed. Covers numeric lookup, GRID-only lookup, a matching pair, mismatch, unknown GRID, actor mismatch, legacy and signed proof HMAC, tamper rejection, companion stamping, attendance schema, and unchanged ledger, tracking, and attendance counts.

`tests/grid_identity_sync_lab_test.php`: 25 passed, 0 failed.

- 250 distinct missing identities were visited. The run was not limited to the first 200.
- Temporary ids `LAB-TEMP-177` and `LAB-TEMP-243` were stored on local Factor users, read back through `GET /index.php/api/v1/factor/identity?action=grid-map`, and written onto null companions.
- A row preset to `WRONG-GRID` was left unchanged by that sync.
- User 2 stayed null while Factor had no GRID, then received `LAB-TEMP-2` after assignment and a forced retry.
- An unreachable Factor URL did not clear `LAB-TEMP-177`.
- An update that kept the same numeric id did not drop the stored GRID when the resolver failed.
- Identity lookup returned 200 for numeric user 177, 422 for a 101-character GRID, and 422 for a mismatched pair.
- `grid-sync-retry` returned 405 on GET.
- Signed and legacy actor proofs verified against Factor.
- Existing `hrms_users`, `inventory_employees`, and `hrms_messages` rows for those users received the temporary GRID. A temporary `tracking_sessions` row for user 177 did too. The two pre-existing tracking sessions point at Factor ids 675 and 776, which are not in `users`, so they correctly stayed null.
- After the run, every `LAB-TEMP-%` value and the temporary tracking session were removed. Stock `quantity_in`, `quantity_out`, and `quantity_on_hand` sums, attendance row identity, tracking coordinates, and message row identity matched the pre-test snapshot.

`database/GRID_ID_SERVER_MIGRATION.sql` was imported on the local module schemas. It reported `preflight passed` and `factor database was not modified`. Factor `users` stayed at 112 rows, id sum 30227, one `grid_id` column, 6 indexes, and 0 stored GRID values. No Factor `ALTER` is present in that file. The earlier lab script that wrote temporary GRID values onto Factor users is retired and is not in the deployment package.

## Not executed

These were not run, and they are not marked passed:

- Browser login with and without a GRID ID.
- Owner provisioning and former-owner privilege removal in the UI.
- Brand, branch, and All Branches screens.
- A live HRMS employee save, a live message send, and a live inventory receipt, approval, or voucher post.
- A live GPS heartbeat through the tracking API.
- An external attendance device import.
- The SQL file on MySQL 5.7.44.
- The PHP files on PHP 7.4.33.
- Finance, procurement, sales, DMS, assets, and project management. They still use numeric Factor ids only.
