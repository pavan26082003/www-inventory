# Factor API compatibility

Numeric Factor user ids remain valid. A missing GRID ID does not block a numeric call. A nonempty GRID ID is resolved by `FactorGridIdentity` and is never treated as an omitted value when it is malformed.

| Endpoint | Numeric only | Matching pair | GRID only | Mismatch / malformed | Actor vs target |
| --- | --- | --- | --- | --- | --- |
| Identity lookup | 200, `grid_id` null or stored | 200 | 200 | 422 | Proof binds only when the caller is acting as that user |
| Identity `grid-map` | 1–50 explicit ids, API key | n/a | n/a | 400 if empty or over 50 | Service key, not a user directory |
| Identity `grid-sync-status` | Read-only | n/a | n/a | n/a | API key |
| Identity `grid-sync-retry` | POST + API key runs one batch | n/a | n/a | GET returns 405 | Service credential, not a browser session |
| Membership check, list, branches | 200 with `grid_id` | 200 | 200 | 422 | Target is not the actor |
| Membership authorize | Proof required | Proof GRID must match | n/a | 422 / 403 | Posted user id cannot replace the proof |
| Module access check and list | 200 with `grid_id` | 200 | 200 | 422 | Target lookup |
| Module access grant, revoke, entry | Proof required | Target pair checked | Target GRID only | 422 | Actor comes from the proof |
| Ownership check | 200 with `grid_id` | 200 | 200 | 422 | Target lookup |
| Employee directory | Proof required | Actor GRID checked | n/a | 422 / 403 | Directory ids are not the actor |
| Module user onboarding | Proof required | Target pair checked | Target GRID only | 422 | Actor cannot be replaced by the target |
| Session authorize, grant, revoke, launch | Session user | Actor or target GRID checked | Target GRID on grant | 422 | Session is the actor |
| Bank, documents, statutory | Unchanged service calls | Subject and actor resolved separately | Subject GRID only | 422 | `actor_user_id` must match the proof when a proof is sent |
| Legacy `users.php` verify | 200, includes `grid_id` | 422 on mismatch | 422 if not exactly one | 422 malformed | API key |
| Legacy membership and module-access | Same contract as the CI controllers | Same | Same | Same | Same |

Aliases still accepted for the target id: `user_id`, `factor_user_id`, `main_user_id`, `id`, `external_user_id`, `canonical_factor_id`.

Brand, branch, module entitlement, and permission checks are unchanged after the identity resolves. Responses that return a Factor user include the verified `grid_id` (null when Factor has not stored one).

GRID is not a password. A signed actor proof or an existing session is still required wherever it was required before.
