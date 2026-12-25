# Layout, height, responsive, and overflow

## 9. Layout and height rules

Do not force every page into equal-height panels.

Use natural document height when:

- The page is a form
- Sections have different lengths
- The user reads top to bottom
- Equal height adds no workflow value
- The current baseline intentionally uses natural height

Use controlled split panels when:

- The page is a true master/detail workspace
- The user selects from a queue and acts on the detail
- The list may contain many records
- Maintaining context is important

For split panels:

- Both panels should feel visually balanced
- Dense panels may scroll internally
- Empty or low-content panels should still keep enough height to look balanced
- Do not force excessive full-viewport heights
- Do not make the entire page horizontally scroll
- Do not let one long list stretch the whole page endlessly; give the dense list a useful viewport height and scroll internally

Do not arbitrarily force exactly four or five visible rows on every list. Choose visible density from viewport, record complexity, and workflow. A balanced “about 4–5 visible items then scroll” target is only a guideline for dense operational queues, not a hard rule for forms or natural-height pages.

### Appraisals baseline

HRMS Appraisals currently uses a natural-height enterprise-card baseline.

Do not reintroduce global fixed-height or full-page equal-height behavior unless explicitly requested.

Specific review or queue pages may use controlled internal scrolling only when it improves the workflow.

## 10. Responsive design system

Responsive design means changing the composition, not shrinking it.

Test relevant layouts around:

- 375px
- 640px
- 768px
- 900px
- 1024px
- 1200px
- 1440px

### Desktop

- Use available width efficiently
- Keep content within a controlled maximum width where appropriate
- Use 4–5 KPI cards per row
- Use split panels when operationally justified
- Keep filters on one or two compact rows

### Laptop

- Reduce column counts
- Preserve readable panel widths
- Wrap action groups
- Avoid clipped dropdowns

### Tablet

- Collapse complex split panels
- Stack major sections
- Allow horizontal table scrolling only inside wrappers
- Convert nonessential side navigation into horizontal scroll or dropdown
- Keep actions accessible

### Mobile

- Use one-column flow
- Make drawers full-width
- Stack form fields
- Keep primary action obvious
- Allow action bars to wrap
- Use minimum 44px touch area where practical
- Keep desktop control density only when still tappable
- Do not hide required information
- Do not make the full page horizontally scroll

Tabs may become:

- Scrollable tab bar
- Select
- Accordion

Choose based on content, not automatically.

## 11. Overflow and scrolling

The full application page must not horizontally scroll.

Use:

```css
min-width: 0;
overflow-x: hidden;
```

or:

```css
overflow-x: clip;
```

where appropriate.

Do not use overflow hiding to conceal incorrect widths.

Tables may horizontally scroll only within a dedicated wrapper.

Lists and detail regions may vertically scroll when:

- The page is a true operational workspace
- The visible height remains useful
- The scrollbar is slim
- Important actions remain accessible

Use:

```css
scrollbar-width: thin;
scrollbar-color: var(--ems-border-control-hover) transparent;
```

Do not arbitrarily force exactly four or five records on every page.

Choose visible density based on viewport, record complexity, and workflow.
