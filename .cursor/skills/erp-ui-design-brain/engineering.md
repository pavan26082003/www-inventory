# Engineering, modules, anti-patterns, and checklist

## Asset placement (mandatory)

When editing or creating ERP module views:

1. Keep page-specific CSS and JS in the same PHP view file as the markup.
2. Scope page CSS and JS to that page only.
3. If shared code is needed across pages in one module only, put it under that module’s assets folder (for example `app/Views/Hrms/assets/` or `app/Views/inventory/assets/`).
4. Do not create a new shared “ERP assets” package for all modules.
5. Do not move page styles/scripts into global `/assets` unless they are truly platform-wide and already belong there.
6. Follow the module’s existing loading pattern (inline blocks in the view, or module asset includes) instead of inventing a new pipeline.

Example module-local layout when shared assets are justified:

```text
app/Views/Hrms/assets/css/...
app/Views/Hrms/assets/js/...
app/Views/inventory/assets/css/...
app/Views/inventory/assets/js/...
```

Page-only styles and scripts still prefer co-location inside the page view.

## 21. JavaScript and API rules

Use Vanilla JavaScript.

Use:

- fetch()
- URL
- URLSearchParams
- FormData
- classList
- Event delegation
- data-* hooks
- Promise chains or async/await consistent with the file

Every API request should:

- Use the correct method
- Use credentials: 'same-origin'
- Include Accept: application/json
- Include X-Requested-With: XMLHttpRequest
- Validate JSON safely
- Check application success
- Restore button state after failure
- Prevent duplicate submission
- Display a safe error

Do not access a database from views or JavaScript.

Do not bypass APIs.

Do not change request or response contracts during visual-only work.

Reinitialize Lucide icons after dynamic rendering when required.

Prefer AJAX/fetch updates for search, filters, and table reloads when the page already has (or can safely use) API endpoints. Avoid full-page reloads for filter-only changes when an API path exists.

## 22. Permission and security rules

Frontend permissions improve usability but are not authoritative.

Never remove or weaken backend permission checks.

Do not show privileged controls unless the user has the relevant permission.

High-risk operations must use exact fine-grained permissions where defined.

Examples:

- Force close
- Score override
- Reopen after completed action
- Delete
- Publish
- Process payroll or financial action
- Export sensitive data

Do not infer authorization from a role name alone when permission data is available.

Escape all dynamic content.

Do not expose:

- Absolute filesystem paths
- Tokens
- Credentials
- Stack traces
- Cross-brand records
- Confidential HR notes
- Unauthorized employee data

## 23. Page-specific guidance

### HRMS Appraisals

Workflow:

Employee self review
→ Manager review
→ HR calibration
→ Approval
→ Final result
→ Letter and acknowledgement
→ Downstream action

Design rules:

- Preserve natural-height card baseline
- Keep KPI rows compact
- Self Review should focus on one employee task
- Team Reviews should prioritize queue → employee context → answers → manager decision
- Calibration should compare self, manager, attendance, and HR component clearly
- Approval Desk should show evidence before the decision area
- Final Results should emphasize weighted score, grade, recommendations, letter, acknowledgement, and actions
- History is read-only
- Reports prioritize tables before charts
- Settings must be grouped by workflow concern
- Do not add DMS dependencies
- Do not expose calibration notes to employees
- Do not modify scoring or permissions during visual-only work

### Finance

- Tables and reconciliation first
- Money right-aligned
- Status and exception handling prominent
- Avoid decorative cards
- Detail drawers for vouchers, journals, invoices, and payments
- Confirm destructive or financial actions

### Procurement

- Show request → sourcing → quotation → PO → invoice → return state clearly
- Use tables for commercial comparison
- Use drawers for vendor, quotation, and PO details
- Approval actions require clear evidence

### Inventory

- Prioritize stock status, movement, location, and quantity
- Tables for stock and transactions
- Operational forms should minimize clicks
- Tracking or route panels may use split workspaces

### DMS

- Prioritize document identity, status, version, owner, permissions, and audit
- Use preview/detail drawers
- Use tables or file lists
- Never obscure permission context

### Asset Management

- Show asset identity, assignment, condition, maintenance, and lifecycle
- Use detail drawer or page
- Use scan/ID actions prominently where relevant

## 24. Anti-patterns

Never generate:

- Generic evenly spaced card walls
- Rainbow badge systems
- Huge empty dashboards
- Large radii (12px, 16px, 20px, 24px for normal controls)
- Heavy shadows
- Decorative graphs
- Fake data
- Modal inside modal
- Placeholder-only labels
- Disabled actions without explanation
- Equal-weight actions
- Tiny body text
- Horizontal page scroll
- Fixed-height panels everywhere
- Full-page forced equal heights on Appraisals
- Duplicate filters
- Duplicate API calls
- Direct style mutation for theme values
- New theme variables when existing --ems-* variables exist
- React/Tailwind code
- UI that removes working features because a mockup does not show them
- A new shared cross-module ERP assets folder for all modules
- Extracting page CSS/JS into separate files when the page already co-locates them successfully
- Unscoped page CSS that leaks into other modules

## 25. Existing-page preservation checklist

Before editing:

- Read the complete file
- Identify all endpoints
- Identify all data attributes
- Identify all event handlers
- Identify all permission checks
- Identify loading, empty, and error states
- Identify responsive CSS
- Identify shared classes
- Identify backend dependencies
- Identify current user workflow

During editing:

- Preserve APIs
- Preserve payloads
- Preserve response keys
- Preserve permission logic
- Preserve DOM hooks
- Preserve all working actions
- Change only the requested scope
- Use existing global tokens
- Keep PHP 7.4 compatibility
- Keep light/dark support
- Keep page CSS/JS in the same view file unless the module already uses shared module assets for that code
- Do not introduce a cross-module ERP assets package

After editing:

- Run PHP lint
- Check JavaScript syntax
- Verify routes
- Verify controller methods
- Verify API calls
- Verify permissions
- Verify loading state
- Verify empty state
- Verify error state
- Verify mobile
- Verify tablet
- Verify laptop
- Verify desktop
- Verify no full-page horizontal scroll
- Verify no new hardcoded theme colors
- Verify no dead controls
- Report exactly what changed

Never claim a check passed unless it was actually performed.
