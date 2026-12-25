# E-Factor API requirements for Customer Support

Customer Support does not read or write Factor tables. These operations must be delivered by the E-Factor team. Until each one exists, Customer Support keeps the related action blocked.

Active SQL replacement details for brands, branches, membership, and display lookups are in `efactor-external-sql-replacement.md`.

Authentication for every operation: a server credential with a directory read scope, sent by the Customer Support server. Browser users do not call these operations directly. Reject missing or wrong credentials with HTTP 401. Reject a credential that lacks the scope with HTTP 403. Use HTTP 404 when the requested person or company does not exist. Use HTTP 429 when the caller must retry later. A successful body is JSON `{ "success": true, "data": { ... } }`.

Company isolation is mandatory. A Factor user id, an email address, or an administrator role in another company is not membership in the requested company.

## 1. Company-scoped employee listing

`POST /employee-directory` with `action=company-employees`.

Request:

- `company_id` integer, required. This is the verified E-Factor company for the Customer Support workspace.
- `q` string, optional exact-prefix or contains search within that company only.
- `page` integer, default 1.
- `per_page` integer, maximum 100.

Response `data`:

- `employees`: array of `{ "factor_user_id", "email", "display_name", "status", "company_id" }`.
- `pagination`: `{ "page", "per_page", "total", "total_pages" }`.

Every returned employee must belong to `company_id`. An empty page is a successful empty company, not a fallback to all Factor users.

The current `action=employees` search has no company filter. Customer Support must not use it as this company's directory.

## 2. Verified company membership

`GET /employee-directory?action=company-membership&factor_user_id={id}&company_id={company}`.

Response `data`:

- `factor_user_id` integer
- `company_id` integer
- `member` boolean
- `status` string, such as `active` or `inactive`

`member: true` is allowed only when that Factor user is an active member of that company. A matching Factor id in the global user table is not sufficient.

## 3. Exact registration check for an invitation without a Factor id

`POST /employee-directory` with `action=registration-lookup`.

Request:

- `company_id` integer, required
- `email` string, required, compared as one exact address
- `invitation_id` string, optional correlation value owned by Customer Support

Response `data`:

- `matched` boolean
- `factor_user_id` integer or null
- `company_id` integer
- `email` string

Set `matched` true only when exactly one account has that email and that account is a member of `company_id`. Zero matches and more than one match both return `matched: false` and no Factor id. Do not use a partial `LIKE` search for this decision.

Customer Support will keep automatic registration detection off until this operation exists. Pending invitation rows stay stored on the Customer Support workspace.
