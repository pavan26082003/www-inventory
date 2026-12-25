# ERP API requirements for Customer Support

Customer Support does not connect to `erp_db` and does not implement these operations. The ERP team owns them. Until they exist, Customer Support does not grant, update, suspend, reactivate, or revoke ERP module access, and it does not open a company workspace from an unverified map.

Active SQL replacement details for branch access are in `erp-external-sql-replacement.md`.

The existing `POST api/v1/erp/authorization/check` does not recognize `source_module=customer_support`. Customer Support already calls that endpoint for a verified map and treats any outcome other than `AUTHORIZED` plus `user_module_access=AUTHORIZED` as denied. Owner or Admin status on another module is not a Customer Support grant. A subscription table is not part of this check.

Authentication: the existing server credential and `authorization:read` scope for reads. Writes need a separate `customer_support:access:write` scope. HTTP 401 for a bad credential, HTTP 403 for the wrong scope or for an actor who is not an active Customer Support administrator of that company, HTTP 404 when the company or user mapping does not exist, HTTP 409 when the idempotency key was already used with a different body.

## 1. Factor-to-ERP identity

`POST api/v1/erp/identity/resolve`

Request: `{ "factor_user_id": 0 }`

Response `data`:

- `factor_user_id`
- `erp_user_id`
- `identity_source` must be `efactor`
- `status` is `active` or another explicit status

Resolve only a verified link where the ERP user id, the external user id, and the Factor user id are the same person. Do not create an ERP user from this read.

## 2. Authoritative company mapping

`POST api/v1/erp/companies/map`

Request: `{ "factor_brand_id": 0 }`

Response `data`:

- `factor_brand_id`
- `erp_brand_id`
- `verified` boolean
- `status`

`verified: true` is allowed only from an authoritative ERP or Factor brand map maintained by ERP. Customer Support will not invent this mapping. A pending local reconciliation row is not this response.

## 3. Active module grant verification

Extend the existing authorization check so `source_module=customer_support` is valid.

Request:

- `factor_user_id`
- `factor_brand_id`
- `factor_branch_id` or null
- `source_module`: `customer_support`

Response:

- `outcome`: `AUTHORIZED` only when the identity, company, and module grant are all active
- `user_module_access`: `AUTHORIZED` or `DENIED`
- `http` status

`AUTHORIZED` requires an active `customer_support` row in company-scoped module access. It must not be implied by another module.

## 4. Company-scoped access changes

`POST api/v1/erp/customer-support/access`

One endpoint, five operations. Customer Support will not write `erp_user_module_access` itself.

Request:

- `operation`: `grant`, `update`, `suspend`, `reactivate`, or `revoke`
- `actor_factor_user_id`: an active Customer Support administrator for that company
- `factor_user_id`: target user
- `erp_brand_id`: from the verified company map
- `branch_id`: integer or null
- `module_key`: `customer_support`
- `access_status`: `active`, `inactive`, `suspended`, or `removed`
- `access_level`: `owner`, `admin`, `manager`, `operator`, `viewer`, or `restricted`
- `idempotency_key`: string unique for this attempt

Expected status by operation:

- `grant` creates or refreshes one active row
- `update` changes level or branch on the existing row
- `suspend` sets `suspended` and blocks entry
- `reactivate` returns a suspended row to `active`
- `revoke` sets `removed` and blocks entry

Response `data`:

- `success` boolean
- `erp_user_module_access_id` integer
- `operation`
- `access_status`
- `already_applied` boolean

Repeating the same idempotency key and body returns the original result. The same user, company, branch, and module must remain one row. Customer Support keeps Give Permissions disabled until this endpoint is available.
