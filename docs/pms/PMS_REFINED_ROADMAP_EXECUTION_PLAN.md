# PMS Refined Roadmap — Execution Plan

Date: 2026-09-04  
Status: Planning Dashboard slice implemented; later slices sequenced, not implied complete

## Product rule

Premium means fast to act in, calm to scan, and explicit about ownership, timing, and blockers. New screens should expose a decision or action before adding another summary card.

## Phase 1 — Planning foundation

### 1A. Planning Dashboard — implemented in this pass

- The existing Dashboard route is now the Planning workspace overview; no second dashboard route or parallel data model was introduced.
- Project Managers, planners, reviewers, and administrators land on Planning. Contributors with work-item access land on My Work.
- The Planning screen leads with a ranked exception queue, delivery pressure, a project watchlist, milestone watch, and recent movement.
- The existing dashboard API remains the source. It now exposes a seven-day planning window and a de-duplicated work-item decision count.
- Existing Timeline, Calendar, Milestones, Projects, and Work Item screens remain the drill-down destinations.

Acceptance: a planner can identify what is at risk, why it needs attention, who owns it, and where to act without first reading a general activity feed.

### 1B. Timeline planning-grade additions — next

1. Add a project-plan commit action that stores baseline start/due dates for included work and milestones.
2. Show schedule variance against the selected baseline; do not overwrite the baseline during routine edits.
3. Calculate critical path from the existing `blocks` / `depends_on` relationship graph and duration/date data.
4. Add baseline and critical-path toggles to the existing Timeline rather than creating another timeline engine.

Acceptance: a PM can answer “what moved from the committed plan?” and “which chain controls the finish date?” from the current Timeline.

### 1C. Planned capacity — after baseline

- New weekly capacity record per person, with effective dates and default hours.
- Assignment demand comes from work-item estimates and assignment dates.
- Planned utilization ships before Timesheets; actual utilization joins logged time later.
- Capacity must use Teams and Project membership as scope, not create a second people directory.

Acceptance: team leads can see allocated, available, and over-capacity hours by person and week even before actual time exists.

### 1D. Roadmap — after baseline and capacity

- Build a quarter-level, initiative-oriented projection of existing project/work/timeline data.
- Reuse dependency and date logic from Timeline.
- No independent roadmap scheduling tables unless a later requirement cannot be represented by existing project, milestone, work, or relationship records.

## Phase 2 — Team and time workflows

### 2A. Teams premium redesign

- Overview: active members, open work, utilization, project mix, and recent activity above the fold.
- Members: dense roster with role, allocation, projects, status, and compact skill tags.
- Workload: horizontal allocated-versus-available bars with explicit over-100% labels.
- Projects: project health and assigned members.
- Skills remain roster tags until the data is rich enough to justify a matrix.

### 2B. Timesheets

- Preserve effort vocabulary: log time against project work, never clock in/out.
- Add Log time to the Work Item detail surface as well as My Timesheet.
- Keep My Timesheet and Team Review separate.
- Reuse a generic approval primitive when timesheet approval is expanded.

### 2C. Notification delivery

- Add reliable email delivery before Automation.
- Every notification type must define its actionable destination and permission check.
- Where safe, support the action in the notification surface instead of only linking to a page.

## Phase 3 — Advanced controls

1. Risk register: probability, impact, mitigation owner, review date, status, and project link.
2. Issue management: validate reuse of the Work Item model with an issue type and blocker relationships before adding a new entity.
3. Generic approval workflow: power change requests, timesheet review, and customer sign-off.
4. Change requests: request, impact analysis, approval, and controlled project-plan update.
5. Resource management: generalize capacity across projects.
6. Finance/Budget, Material Requests, and Procurement Requests.
7. Project Health Dashboard, then Executive Portfolio Dashboard after cost data is available.
8. Automation engine after notification delivery.
9. Vertical templates as curated content over the existing preset mechanism.
10. AI capabilities only after sufficient workflow history and outcome data exist.

## Cross-cutting UX contract

- Command palette for navigation and create actions.
- Inline editing for single-field changes; forms or drawers for multi-field work.
- Optimistic movement with visible rollback/error recovery.
- Progressive disclosure: 4–6 primary fields before optional custom fields.
- Multi-select and bulk actions on operational tables.
- Status colors only for health, priority, and exceptions, always paired with text.
- Plain error and empty-state language that states the next available action.

## Visual validation order

The Planning Dashboard is the test surface for ink/paper contrast, signal blue, hairline structure, Space Grotesk headings, IBM Plex Sans UI text, and IBM Plex Mono codes/dates. Extend the system to Teams only after the Planning screen is accepted; then carry the same tokens into Timesheets and advanced modules.
