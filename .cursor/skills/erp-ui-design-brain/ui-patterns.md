# UI patterns

## 12. KPI design rules

KPIs must be compact.

A KPI should include:

- Short label
- Useful value
- Optional short note
- Optional compact Lucide icon

Avoid:

- Large decorative numbers
- Duplicate KPIs
- Long explanations inside KPI cards
- Charts inside every KPI
- Empty marketing-style metric cards

Preferred count:

- 4 or 5 per row
- 6 only when compact and responsive

## 13. Table rules

Tables are the default for dense operational records.

Requirements:

- Meaningful columns only
- Sticky header for scrollable tables
- Numeric columns right-aligned
- Clear sort state where sorting exists
- Compact row actions
- Status chips
- Empty state inside the table container
- Pagination or controlled loading for large data sets
- Horizontal scroll only inside the table wrapper
- Responsive column prioritization where appropriate

Do not hide critical columns on mobile without another way to access them.

Use a detail drawer for secondary fields.

## 14. Card and list rules

Cards should represent a coherent entity or workflow item.

A good card hierarchy:

- Identity/title
- Status
- Key metadata
- Operational metric
- Contextual action

Do not place every field on the card.

When a card is navigable, the full card may be clickable, but nested actions must remain distinct.

Use consistent visual slots for:

- Icon/avatar
- Main text
- Status
- Actions

## 15. Forms

### Structure

Use grouped sections.

Use two-column desktop layouts when fields are short and logically paired.

Use single-column layouts when:

- The form is long
- Fields need explanation
- The user must read carefully
- Mobile behavior is central

Collapse to one column on smaller screens.

### Labels

- Always visible
- Above inputs by default
- Clear required markers
- Placeholder only for examples
- Helper text only where useful

### Validation

- Validate on blur or submit
- Show inline errors near fields
- Show a summary for large forms
- Do not disable Save without explaining why
- Prevent duplicate submissions

### Actions

Typical hierarchy:

- Primary: Save, Submit, Publish
- Secondary: Save draft, Preview
- Tertiary: Cancel, Close
- Destructive: Delete, Reject, Force close

Use verb-first labels.

## 16. Drawers, modals, popovers, and menus

### Drawer

Use for:

- Detail
- Edit
- Review
- Evidence
- Long forms
- Contextual sub-task

Must include:

- Title
- Context
- Close button
- Internal scroll when needed
- Clear footer actions
- Escape support when existing infrastructure allows
- Viewport-safe width

### Modal

Use only for short focused actions.

Must include:

- Clear title
- Close button
- Cancel
- Confirm action
- Mandatory reason input when required
- Escape support
- Focus behavior where possible

### Popover

Use for small contextual interactive content.

Do not use a popover for long forms.

### Dropdown menu

Use for 3–9 contextual actions.

Put destructive actions last and visually separated.

## 17. Navigation, tabs, and section navigation

Primary module navigation must remain visible and understandable.

Use active states.

Do not hide important desktop navigation behind a hamburger menu.

For settings or large modules:

- Use side navigation on wide screens when useful
- Use horizontal scroll or a select on narrower screens

Tabs should represent peer sections, not sequential steps.

## 18. Loading, empty, error, and success states

Every async region needs:

- Loading state
- Empty state
- Error state
- Loaded state

### Loading

Use a compact loading state.

Use skeletons only when the layout is predictable and the load is long enough to justify them.

Do not add complex skeleton systems to every page.

Button actions may use an inline spinner.

### Empty state

Use:

- Compact icon
- Clear headline
- Short explanation
- Next action when appropriate

Illustrations are optional, not mandatory.

### Error state

Show a safe and meaningful error.

Do not silently log errors only to the console.

Do not leave permanent “Loading…” text after failure.

### Success

Use a toast or inline confirmation according to importance.

Do not show fake success before the API confirms success.

## 19. Status design

Use compact 5px-radius status chips.

Common semantic groups:

- Neutral: draft, inactive, archived
- Information: submitted, published
- Progress: pending, in progress, processing
- Success: approved, completed, active, locked
- Warning: sent back, partial, attention
- Danger: failed, rejected, cancelled, blocked
- Superseded: muted

Do not give every status a random bright color.

Do not hardcode colors in JavaScript.

Map status text to semantic CSS classes.

## 20. Interaction rules

Every visible control must be functional.

Do not create:

- Dead buttons
- Demo tabs
- Fake export buttons
- Mock pagination
- Placeholder links
- Static success messages
- Buttons that only show a toast
- Controls without handlers
- Repeated dummy rows presented as real data

A control must:

- Work
- Be hidden
- Be disabled with explanation
- Be explicitly marked unavailable

Use class changes rather than direct style mutation.

Prefer:

```javascript
element.classList.add('is-active');
element.classList.remove('is-loading');
```

Avoid:

```javascript
element.style.background = '#ffffff';
```
