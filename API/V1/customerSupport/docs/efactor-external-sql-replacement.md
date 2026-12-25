# E-Factor API requirements — active Customer Support SQL replacements

Customer Support currently reads Factor data through Customer Support-owned resolvers. Those resolvers must be replaced by approved E-Factor HTTP APIs. This document lists the exact active reads. Do not invent endpoints. Until each operation exists, the named current reader remains for historical workflows.

Authentication for every operation: server credential with a Factor identity read scope. HTTP 401 for a bad credential, HTTP 403 for the wrong scope, HTTP 404 when the brand, branch, or user does not exist, HTTP 429 when the caller must retry. Success body: `{ "success": true, "data": { ... } }`.

Related company-directory requirements remain in `efactor-company-identity-api.md`.

## 1. Brand by id — replaces BrandResolver

Current reader: `App\Services\CustomerSupport\BrandResolver::getBrandById`

Database: `factor_db2.brands`

Inputs: `brand_id` integer

Required response fields: `id`, `name`, `user_id`, `brandlogo`, `website_url`, `social_media`, `server_url`, `app_download_links`, `server_name`, `server_type`, `server_creation_date`, `server_member_count`, `server_verification_status`, `server_invite_link`, `brand_description`, `key_products`, `headquarters_location`, `parent_company`, `contact_email`, `partnerships`

Consumers: `SupportWorkspaceService`, `BrandContext`, `EmailTemplateService`, `IntegrationCustomerResolver`

Failure when unavailable: workspace activation and branded email fail closed for a missing brand. Historical default workspace must keep resolving brand 27.

Approved equivalent today: none.

## 2. Branches by brand — replaces BranchResolver

Current reader: `App\Services\CustomerSupport\BranchResolver`

Database: `factor_db2.branches`

Inputs: `brand_id` integer, optional `active_only` boolean, optional `branch_id` integer for a single lookup

Required response fields: `id`, `brand_id`, `branch_code`, `name`, `legal_name`, `branch_type`, `is_head_office`, `parent_branch_id`, `address_line1`, `address_line2`, `city`, `state`, `postal_code`, `country`, `contact_email`, `contact_phone`, `timezone`, `status`, `created_at`, `updated_at`, `deleted_at`

Soft-deleted rows (`deleted_at` set) must be omitted from normal lookups.

Consumers: `TicketService`, `CustomerBranchResolver`, `ErpBranchAccessService`, `BranchValidationService`, `BranchScopeContext`, ticket detail view through `CustomerBranchResolver`

Failure when unavailable: specific branch selection is denied. Brand-wide tickets without a branch may continue.

Approved equivalent today: none.

## 3. Brand owner user id — replaces CustomerPortalRoleService::brandOwnerUserId

Current reader: `App\Services\CustomerSupport\CustomerPortalRoleService`

Database: `factor_db2.brands` column `user_id`

Inputs: `factor_brand_id` integer

Required response fields: `factor_brand_id`, `owner_factor_user_id`

Consumers: portal role derivation (`COMPANY_OWNER`)

Failure when unavailable: treat the actor as not the company owner. Do not invent ownership.

Approved equivalent today: none.

## 4. Internal requester display — replaces InternalRequesterResolver

Current reader: `App\Services\CustomerSupport\InternalRequesterResolver`

Database: `factor_db2.users`

Inputs: `factor_user_id` integer

Required response fields: `id`, `first_name`, `last_name`, `email`, and eligibility where `deleted = 0`, `status = active`, `disable_login = 0`

Consumers: `TicketService` internal requester resolution, integration customer resolution, HRMS/DMS/Asset/Procurement/Inventory support requesters that call this Customer Support service

Failure when unavailable: return `ok: false` and block internal-requester ticket creation that depends on that identity.

Approved equivalent today: employee-directory `action=employee` returns a user by id but does not apply the same eligibility filters. Do not treat that search as a drop-in replacement until eligibility and company association are part of the contract.

## 5. Portal identity display names — replaces CustomerPortalIdentityProvisioningService::displayUsers

Current reader: `App\Services\CustomerSupport\CustomerPortalIdentityProvisioningService`

Database: `factor_db2.users` columns `id`, `first_name`, `last_name`, `email`

Inputs: list of already-authorized `factor_user_id` values

Required response fields: same display fields for each id

Consumers: portal identity provisioning UI display only. Membership eligibility stays in FactorBrandMembershipResolver.

Failure when unavailable: show Factor user id placeholders. Do not invent emails.

Approved equivalent today: none for batch display with membership already proven.

## 6. Brand membership — replaces FactorBrandMembershipResolver

Current reader: `App\Services\CustomerSupport\FactorBrandMembershipResolver` over `App\Services\Factor\FactorBrandMembershipService`

Database: `factor_db2.users`, `factor_db2.brands`, `factor_db2.factor_user_brand_members`

Inputs: `factor_user_id`, `factor_brand_id`

Required response fields: authorized boolean, and for listing APIs the brand or user collections already used by portal identity linking

Consumers: `CustomerPortalIdentityProvisioningService`, `IntegrationCustomerResolver`

Failure when unavailable: deny portal identity linking and brand-authorized integration customer resolution.

Approved equivalent today: none.

## Customer Support client readiness

`App\Services\CustomerSupport\EfactorIdentityApiClient` exposes the contract and fail-closed methods for each operation above. `EfactorEmployeeDirectoryApiClient` already fails closed for company listing and membership. Historical BrandResolver, BranchResolver, and related readers remain until these APIs are delivered so the existing desk keeps working.
