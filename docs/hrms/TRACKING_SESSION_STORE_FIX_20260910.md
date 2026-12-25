# Tracking session-store failure and misleading employee message

Date: 2026-09-10. Implemented in the local repository only.

## What the server evidence proves

The supplied console output identifies `data.reason = session_store_unavailable` for `POST /API/V1/Tracking/sessions.php?action=start`.

The existing Tracking bootstrap used the employee-link message for nearly every non-cookie authentication failure. Consequently, the toast "Your ERP sign-in could not be linked to an active HRMS employee record" did not prove a missing employee mapping.

The reported reason is assigned before the HRMS employee lookup: failure to open/read the portal's login-session database, prepare the session-table query, or handle an exception in that stage. The precise production cause is not established by the screenshot. No employee-link data correction is justified from this evidence alone.

## Confirmed local defects and changes

1. **Deployed config ignored.** The standalone API formerly resolved session DB settings from environment keys and hard-coded development defaults. It did not read the deployed Config/Database.php defaults used by portal login. Hosts configuring the connection in that PHP file could therefore have working portal login and failing Tracking authentication.
2. **ERP business connection confused with session storage.** Legacy ERP_DB_* settings were used as a session fallback, although they describe a different ERP business database. The session resolver now uses explicit ERP_SESSION_DB_* overrides, then environment settings for the selected CI connection group, then that group's deployed configuration defaults. ERP_DB_* no longer selects a session store.
3. **Session configuration drift.** The resolver reads App session cookie, table, database group and expiration settings, plus port, charset and table prefix. Explicit empty passwords are preserved. Invalid table identifiers/ports and unsupported session drivers fail closed.
4. **Misleading error message.** Session/HRMS store failures now report an inaccessible database and explain that the employee link was not verified. Only actual unmapped/inactive employee outcomes use the employee-link message.
5. **Query failures misclassified.** A false session-query execute result is now treated as a store failure, not as a missing session.
6. **Safe troubleshooting detail.** Session-store failures retain HTTP 401 and data.reason for client compatibility and add data.stage and numeric data.database_error_code. PHP's error log also records these safe values. No credential, database name, query, cookie value or session blob is included. Successful response shapes are unchanged.
7. **Integer env resolution.** Tracking's integer settings now use the same environment sources, including .env, as the new session configuration reader.

Configuration classes are inspected through Reflection default properties without running their constructors or opening a database. The existing framework files are loaded as class definitions only. No shared authentication, CI config, Employee Master data, Tracking client JS, views, routes or schema was changed.

## Exact upload list

For **this Tracking fix**, add only this runtime file to the previously supplied HRMS update ZIP:

```text
API/V1/Tracking/_bootstrap.php
```

Preserve that path and filename, including the leading underscore. This is the bootstrap used by the URL in the screenshot; do not upload it into a different root-level V1 folder.

This file is shared by the deployed Tracking sessions, map, location, heartbeat, proof, geofence and health endpoints. Those endpoint scripts and TrackingAssets are unchanged and do not need resending for this patch.

Do not delete Tracking or HRMS. Back up the server copy and replace this file. If OPcache retains old PHP files, have the host invalidate/reload it; reload the browser page afterward. Restore the backed-up file to roll back.

## Server configuration that must remain available

Do **not** overwrite these server files with local credentials:

- app/Config/Database.php and app/Config/App.php: existing portal login/session configuration.
- system/Config/BaseConfig.php and system/Database/Config.php: existing CI4 framework dependencies, not modified by this patch.
- Production .env and existing credentials.

Tracking uses three distinct stores:

| Store | Required source |
| --- | --- |
| Portal login sessions | Deployed Database/App settings, selected CI group environment settings, or explicit ERP_SESSION_DB_* override |
| HRMS employee mapping and related queries | Existing HRMS_DB_HOST / PORT / USERNAME / PASSWORD / DATABASE environment settings consumed by the standalone API |
| Tracking work sessions, location and evidence data | Existing TRACKING_DB_HOST / PORT / USERNAME / PASSWORD / DATABASE environment settings consumed by the standalone API |

The latter two standalone connections still require correct server environment settings. This patch does not import their credentials from HRMS_Database.php or Tracking_Database.php, create missing schemas/tables, grant MySQL permissions or repair server connectivity.

If the deployed CI configuration computes session credentials in constructors/registrars, uses a DSN, or otherwise differs from literal defaults, provide explicit ERP_SESSION_DB_HOST, ERP_SESSION_DB_USERNAME, ERP_SESSION_DB_PASSWORD, ERP_SESSION_DB_DATABASE and ERP_SESSION_DB_PORT values on the server. ERP_SESSION_TABLE and ERP_SESSION_COOKIE are optional overrides. Do not disclose passwords in screenshots/messages.

This installed bridge supports the existing MySQL CI DatabaseHandler. It does not silently substitute a DB session store for a file/Redis/custom handler.

## If the server still fails

Open DevTools > Network > the failing sessions.php?action=start request > Response. Send only:

- success and message;
- data.reason;
- data.stage;
- data.database_error_code.

Do not send cookies, request authentication headers or passwords.

Typical diagnostics to investigate with the host:

- stage=configuration, code=0: configuration file/group/driver/table validation failed; confirm the deployed settings and framework files.
- stage=connect: inspect the connection settings, MySQL availability and numeric error code.
- stage=prepare: confirm the selected database contains the configured session table and expected columns.
- stage=execute: check the database user's SELECT permission and query execution failure.
- stage=read: inspect statement result handling.

The host's PHP error log contains matching `[Tracking authentication]` entries; this does not require app/Config/Logger.php. A subsequent `hrms_store_unavailable` would identify the next store, not the portal session store.

The browser inspector unload-policy warning and runtime.lastError message do not establish the cause of the PHP endpoint's session_store_unavailable response; they were not altered.

## Verification

- PHP 8.2.31 local CLI; exact PHP 7.4.33 execution NOT RUN.
- 33/33 offline configuration/message checks passed.
- 19/19 isolated authentication checks passed under php -n with fake mysqli classes and no real database access.
- Existing Tracking PHP 7.4 static scan/lint passed for all eight Tracking API PHP files; portable auth result-fetch checks passed.
- Tests exercise config-only deployment, environment precedence, alternate session group, prefixes, explicit blank password, invalid config rejection, connect/prepare/execute failures, actual missing/inactive employee rejection, successful identity/brand resolution and ignored client-supplied actor IDs.
- No server login, requests to efactor.tech, real database connections/writes, user/employee mapping changes or schema changes were performed.
- Database changes: none. No SQL is needed for the code patch.
- Production Start Work is NOT VERIFIED. Server database settings/access may still need correction; this is not a claim that all server Tracking failures are resolved.

## Exact changed/created files and SHA-256

### API/V1/Tracking/_bootstrap.php

Type: modified. Tracking runtime fix.

Before: E9A21FFA5C6ED41543DAB1C8B94276E6E37719AE855150AB52F50435B65AEE7F  
After: 8DF61A82ED26F5B396B42843662F8171708D8DC3D2B8F0B7B2122C313748CEA7

### tests/hrms/tracking_session_configuration_test.php

Type: new. Offline regression test; do not upload as a public endpoint.

Before: not present  
After: 122F3F6A398B1448AFC176DF74BA2D03184B388EA00321032B6069E686C400E2

### tests/hrms/tracking_auth_store_offline_test.php

Type: new. Offline regression test; do not upload as a public endpoint.

Before: not present  
After: 10A56B7B00D2CF77BB7523D5DB704B28D01985EFC149B58DE332D6B7F213E185

This report is the additional new artifact: docs/hrms/TRACKING_SESSION_STORE_FIX_20260910.md. Its own hash is intentionally omitted to avoid self-reference.

Verified unchanged against the pre-run hashes: app/Config/Database.php, app/Config/App.php, TrackingAssets/js/tracking-client.js and tests/hrms/hrms_tracking_php74_scan.php. Prior HRMS dependency fixes were not changed by this task.

## Captured test output

```text
PASS Deployed Database.php settings replace hard-coded local defaults
PASS Configured port and prefixed session table
PASS App.php session cookie and lifetime
PASS ERP business database cannot redirect session lookup
PASS Selected CI group environment overrides deployed defaults
PASS Explicit Tracking session override has priority
PASS Explicit empty password is not replaced by local password
PASS Password whitespace preserved
PASS App sessionDBGroup selects the correct database group
PASS Configured default group and its environment overrides
PASS Explicit group and exact table override
PASS Explicit table is not prefixed twice
PASS Already-prefixed table remains unchanged
PASS Invalid table identifier fails closed
PASS Missing DB group fails closed
PASS Invalid port fails closed
PASS Out-of-range port fails closed
PASS Negative lifetime fails closed
PASS Empty session schema fails closed
PASS Unsupported session handler does not silently read a database
PASS DSN is not silently ignored
PASS Zero session lifetime retained
PASS Reported session-store outage does not blame employee mapping
PASS HRMS store outage has a database-specific message
PASS Actual missing employee mapping keeps its specific message
PASS Inactive employee remains denied
PASS Missing cookie still requests login
PASS Unreadable session is not reported as missing employee
PASS Actual deployed Database config can be inspected without CI bootstrap
PASS Actual deployed App config can be inspected without starting a session
PASS Real actor path without cookie is denied before any database call
PASS Integer settings use common environment resolution
PASS Integer settings support injected environment values
RESULT checks=33 failures=0 database_connections=0 network_requests=0

[Tracking authentication] reason=session_store_unavailable stage=connect code=1045
PASS connect failure denies authentication
PASS connect failure occurs before HRMS mapping
PASS connect failure does not accuse employee mapping
PASS connect response diagnostic contains only stage and numeric code
PASS prepare failure denies authentication
PASS prepare failure occurs before HRMS mapping
PASS prepare failure does not accuse employee mapping
PASS prepare response diagnostic contains only stage and numeric code
[Tracking authentication] reason=session_store_unavailable stage=prepare code=1146
PASS execute failure denies authentication
PASS execute failure occurs before HRMS mapping
PASS execute failure does not accuse employee mapping
PASS execute response diagnostic contains only stage and numeric code
[Tracking authentication] reason=session_store_unavailable stage=execute code=1142
PASS Missing session still requires login
PASS Actual unmapped employee remains rejected
PASS Inactive employee remains rejected
PASS Authenticated identity comes from session and HRMS, not request IDs
PASS Server-resolved brand and actor contract retained
PASS Successful mapping clears failure reason
PASS Successful mapping clears stale diagnostics
RESULT checks=19 failures=0 real_database_connections=0 network_requests=0

=== TRACKING API — PHP 7.4 COMPATIBILITY SCAN ===

PASS     API/V1/Tracking/_bootstrap.php
PASS     API/V1/Tracking/sessions.php
PASS     API/V1/Tracking/location.php
PASS     API/V1/Tracking/heartbeat.php
PASS     API/V1/Tracking/proof.php
PASS     API/V1/Tracking/map.php
PASS     API/V1/Tracking/geofence.php
PASS     API/V1/Tracking/health.php

-- mysqlnd dependence in the auth chain --
PASS     tracking_actor_from_erp_session() uses the portable fetch helper
PASS     portable fetch helper falls back to bind_result()

RESULT: PASS
```

Database error codes in the isolated test output are synthetic fixtures, not errors read from production.
