# Information display decision matrix

Use this matrix before choosing a component.

## Use a table when

- Users compare repeated fields across many records
- Columns matter
- Sorting matters
- Numeric alignment matters
- Export matters
- Dense operational data is required
- Financial or inventory records are displayed

Examples:

- Employees
- Payroll records
- Purchase orders
- Stock transactions
- Audit logs
- Reports
- Vouchers
- Invoices

Table requirements:

- Sticky header when internally scrollable
- Numeric columns right-aligned
- Compact row height
- Clear row actions
- Filters above
- Horizontal scroll only inside the table wrapper
- Detail information in a drawer rather than too many columns

## Use a card list when

- Each entity needs identity, status, and quick context
- Users scan profiles or workflow items
- The record has only a few important fields
- A selected card opens a detail area
- Mobile behavior matters more than column comparison

Examples:

- Manager review queue
- Approval queue
- Job openings
- Projects
- Assignments
- Notifications

Avoid using cards for dense financial data.

## Use KPI cards when

- A single value supports an operational decision
- The metric is current and actionable
- It provides quick status before entering detail

Use four or five per row when possible.

Six are allowed only if readable and responsive.

## Use a drawer when

- The user needs secondary details without losing the list context
- A record requires review or editing
- The task is longer than a small modal
- The user needs evidence, history, or several grouped sections

Right-side drawer:

- Record detail
- Edit form
- Approval/review
- Evidence
- History

Left-side drawer:

- Navigation only

Desktop drawer width should generally remain controlled. Use wider drawers only for complex forms or document review.

## Use a modal when

- The action is short and focused
- Confirmation is required
- A mandatory reason must be collected
- A small form can be completed without scrolling

Examples:

- Delete confirmation
- Reject reason
- Force-close reason
- Small create form
- Reassign confirmation

Do not place a modal inside another modal.

If content requires substantial scrolling, use a drawer or page.

## Use tabs when

- Several peer sections belong to the same entity
- Users switch between related categories
- Each tab contains meaningful content
- There are 2–7 tabs

Examples:

- Employee profile: Overview, Documents, Payroll, History
- Settings: General, Workflow, Notifications, Permissions
- Record detail: Summary, Items, Approvals, Audit

Do not use tabs to hide sequential workflow steps.

## Use an accordion when

- Long supporting sections need progressive disclosure
- Content is secondary
- Mobile layout would be too long
- Settings or help content can be grouped

Do not hide essential primary actions inside collapsed accordions.

## Use a stepper or progress indicator when

- The user is completing a true sequence
- Order matters
- The user benefits from knowing what is complete and what remains

Examples:

- Employee onboarding
- Procurement workflow
- Appraisal workflow
- Multi-step setup
- Request approval chain

Do not use a stepper for unrelated tabs.

## Use a timeline when

- Chronology matters
- Audit events or status changes are displayed
- The user needs who, what, and when

## Use a chart when

- A trend, proportion, or comparison is difficult to understand from a table alone
- The chart produces an actionable insight
- Data is real

Tables and operational lists come before charts.

Do not add decorative charts.
