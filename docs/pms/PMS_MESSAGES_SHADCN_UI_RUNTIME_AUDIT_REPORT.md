# PMS Messages — Shadcn-Inspired UI & Runtime Audit

Audit date: 2 September 2026  
Mode: read-only repository, schema, log, route, and runtime inspection  
Target stack: CodeIgniter 4, PHP 7.4.33, MySQL, server-rendered PHP, Vanilla JavaScript, existing PMS CSS/theme primitives

No application source, route, asset, schema, or data was changed. No SQL patch, React package, Node package, Tailwind dependency, shadcn package, or WebSocket component was created.

## 1. Executive Verdict

**BACKEND BLOCKERS BEFORE UI REBUILD**

The underlying messaging design is reusable, but the installed runtime is not presently a working baseline for a UI rebuild:

- ProjectManagementMessagingModel::requireMessagingSchema() requires twelve messaging tables. The live project_management_db database is missing pm_message_reactions, pm_message_saves, and pm_message_pins.
- A direct read-only invocation of ProjectManagementMessagingModel::getInitialData() throws a RuntimeException naming those three missing tables. Apache access logs show the same user-visible effect: project-management/messages/init has repeatedly returned HTTP 503 with a 378-byte response from at least 29 August through 2 September 2026.
- The exception tells operators to run PMS_Messaging_Enhancements_Phase1.sql and PMS_Messaging_Enhancements_Phase2.sql, but neither patch exists in the repository. There is no source-controlled way to reconcile the installed schema.
- Message attachments are written beneath the web document root through app/Config/PMS_Storage.php and ProjectManagementStorageService. An unauthenticated request to /files/users/ returned an Apache directory index. A future message attachment can therefore bypass the authorized download controller if its direct storage URL is found.

The first release gate is to reconcile the schema and make attachment bytes non-public. After that, the existing controllers, model boundaries, ERP identity, membership checks, context resolvers, and scheduled/reminder domain logic are sound enough to support an incremental Vanilla JS/CSS rebuild. A duplicate messaging backend is neither needed nor recommended.

Evidence limitations and checks:

- The in-app browser reached the local PMS sign-in screen, but no authenticated browser session was available. Authenticated visual interaction and measured browser geometry could not be completed. Layout findings therefore come from the rendered view/CSS structure, route behavior, database inspection, and server logs.
- php spark routes confirmed the active page and API mappings.
- PHP syntax checks passed under the installed PHP 8.2.31 runtime for the Messages and Collaboration API controllers, messaging/context models, collaboration service, dispatcher command, and messages view.
- node --check passed for ProjectManagementAssets/js/project-management.js.
- The declared deployment target is PHP 7.4.33; compatibility was not executed against an actual PHP 7.4.33 binary in this audit.

## 2. Current Messages Architecture

### Request and rendering flow

1. GET project-management/page/messages is routed through app/Config/ProjectManagementRoutes.php to ProjectManagementController::page().
2. ProjectManagementBaseController::renderProjectManagementPage() checks project_management.messages.view and renders app/Views/ProjectManagement/pages/messages.php in the existing PMS shell.
3. The page uses the shared ProjectManagementAssets/css/project-management.css and ProjectManagementAssets/js/project-management.js, plus two large inline style blocks and a large inline page script in messages.php.
4. Page JavaScript calls legacy current-path aliases such as messages/init and collaboration/context through the PMS API helper.
5. API/V1/ProjectManagement/ProjectManagementMessagesApiController.php delegates message operations to ProjectManagementMessagingModel.
6. API/V1/ProjectManagement/ProjectManagementCollaborationApiController.php delegates PMS entity sharing/conversion to ProjectManagementCollaborationService and ProjectManagementMessageContextModel.

### Active route families

app/Config/ProjectManagementRoutes.php defines two aliases for the same controllers:

- Legacy/current UI aliases at lines 168–197: project-management/messages/... and project-management/collaboration/....
- Versioned aliases at lines 352–379: project-management/api/v1/messages/... and project-management/api/v1/collaboration/....

The current view uses the legacy aliases. This does not create duplicate backend state, but it leaves the page coupled to transitional routes even though canonical versioned routes exist.

Important operations include:

| Capability | Controller method |
|---|---|
| Initial lists/counts | ProjectManagementMessagesApiController::messagesInit |
| Thread read/search | messageThread |
| Direct/channel creation | startDirectMessage / ensureMessageChannel |
| Send/edit/delete/read | sendMessage / updateMessage / deleteMessage / markMessageThreadRead |
| Saved/pin/reaction | savedMessages / toggleSavedMessage / togglePinnedMessage / toggleMessageReaction |
| Scheduled/reminders | scheduleMessage, scheduledMessages, update/cancel; set/list/cancel reminders |
| Attachments | uploadMessageAttachment / downloadMessageAttachment |
| Entity resolve/share | ProjectManagementCollaborationApiController::resolveContext / shareOptions / shareContext |
| Message-to-work/comment | collaboration controller methods backed by ProjectManagementCollaborationService |

### Canonical backend components

- API/V1/ProjectManagement/ProjectManagementMessagesApiController.php
- API/V1/ProjectManagement/ProjectManagementCollaborationApiController.php
- app/Models/ProjectManagement/ProjectManagementMessagingModel.php
- app/Models/ProjectManagement/ProjectManagementMessageContextModel.php
- app/Services/ProjectManagement/ProjectManagementCollaborationService.php
- app/Services/ProjectManagement/ProjectManagementStorageService.php
- app/Commands/ProjectManagement/DispatchMessagingDue.php
- app/Config/PMS_Storage.php
- app/Config/ProjectManagementRoutes.php

ERP identity is authoritative. Sender and participant IDs resolve to ERP users; no PMS-local user identity exists and no HRMS dependency is needed for the basic identity path.

### Conversation types and access sources

- Direct: explicit active rows in pm_message_thread_members.
- Team: an active Team and active lead/member relationship.
- Project: project owner or active pm_project_member row; deleted projects are rejected.

### Live table reconciliation

The schema guard at ProjectManagementMessagingModel.php:2486 makes every major operation depend on the full enhancement schema.

| Required table | Live state | Live row summary |
|---|---:|---:|
| pm_message_threads | Present | 4 active |
| pm_message_thread_members | Present | 4 active |
| pm_messages | Present | 1 text message |
| pm_message_attachments | Present | 0 |
| pm_message_mentions | Present | 0 |
| pm_message_contexts | Present | 0 |
| pm_message_reactions | **Missing** | — |
| pm_message_saves | **Missing** | — |
| pm_message_pins | **Missing** | — |
| pm_message_reminders | Present | 0 |
| pm_scheduled_messages | Present | 0 |

No foreign-key constraints were found for the installed message tables. Referential cleanup is therefore application-controlled.

## 3. Current Feature Inventory

| Feature | Exists | Backend maturity | UI maturity | Notes |
|---|---:|---|---|---|
| DMs | Yes | Substantial | Usable when init works | ERP-user search, active module access, member-based authorization |
| Team channels | Yes | Substantial | Usable when init works | Active Team and lead/member access are enforced |
| Project channels | Yes | Substantial with lifecycle gap | Usable when init works | Archived/cancelled status is not rejected |
| DMs / Teams / Projects tabs | Yes | N/A | Implemented | Semantic state exists, but CSS has overlapping generations |
| Conversation search | Yes | Mixed | Implemented | Sidebar search is client-only; message search is server-side LIKE |
| Read/unread | Yes | Substantial | Stale without refresh | Opening a GET thread marks it read |
| Mentions | Yes | Substantial | Implemented | User and Team tokens; menu capped to 10 matches |
| Replies | Yes | Storage only | Weak | parent_message_id exists; replies remain flat in the main timeline |
| Attachments | Yes | Security/atomicity blocker | Partial | Two-step send then sequential upload; storage is publicly reachable |
| Edit/delete own | Yes | Good ownership check | Implemented | Soft delete; cleanup is incomplete without FKs |
| Reactions | Code/routes only in current runtime | Blocked | Present but unusable | Required table is missing |
| Saved messages | Code/routes only in current runtime | Blocked | Present but unusable | Required table is missing |
| Pinned messages | Code/routes only in current runtime | Blocked | Present but unusable | Required table is missing |
| Message search | Yes | Bounded but unpaginated | Implemented | Up to 500 results/messages |
| PMS entity cards | Yes | Broad and permission-aware | Generic | Ten supported types; live access is rechecked |
| Message to Work Item | Yes | Delegates to domain rules | Implemented | Conversion is stronger than simple link authorization |
| Message to Comment | Yes | Delegates to domain rules | Implemented | Uses normal comment creation permission path |
| Scheduled messages | Yes | Persisted, dispatcher-dependent | Implemented | No registered local scheduler was found |
| Reminders | Yes | Persisted, dispatcher-dependent | Implemented | Private and deep-linked; no registered scheduler was found |
| Context/details panel | Yes | Derived from thread payload | Partial | Collapsed by default; insufficient type-specific data |
| Automatic HTTP polling | **No** | Missing | Manual refresh only | No interval, visibility handling, or incremental cursor |
| Native browser dialogs in Messages page | No | N/A | Good | Custom confirm and PMS toasts are used |

## 4. What Is Going Wrong Now

### UI / layout problems

- app/Views/ProjectManagement/pages/messages.php contains two complete inline style layers. The first starts at line 2 and the second “Shadcn-inspired” layer starts around line 199. Both redefine pm-messages-page, pm-msg-layout, message rows, composer, details, and breakpoints. The cascade—not one component contract—decides the result.
- renderMessages() at messages.php:838 emits replies into the same message stream as roots. parent_message_id is displayed as reply context, but there is no thread pane or reply count control.
- Context is one generic renderer driven by the currently loaded thread payload. DM, Team, and Project contexts do not reach the target information hierarchy.
- The view is 132 KB and approximately 1,049 lines, combining markup, two CSS systems, state, API orchestration, rendering, modal behavior, and event delegation. It is page-scoped, but no longer maintainably componentized.

### Responsive problems

- pm-messages-page is defined first as height: calc(100vh - 118px) with min-height: 640px at messages.php:3, redefined as calc(100vh - 104px) with min-height: 620px in the second style layer, and changed again to calc(100vh - 86px) with min-height: 560px in the 680px container query at line 450.
- A short Windows viewport, browser chrome, display scaling, or PMS shell header taller than the assumed subtraction can force the page beyond usable height while the page itself remains overflow: hidden.
- The first layout uses 300px + flexible conversation + optional 310px context at lines 9–10. The second layer replaces those values with minmax ranges, while both viewport media queries and container queries remain active. At the same browser width, the shell/sidebar can change content width without changing viewport rules.
- pm-msg-nav-scroll, pm-msg-message-list, and pm-msg-details-scroll each own overflow. Pane scrolling is appropriate, but it is nested under a fixed/minimum-height page and shell scrolling, which makes duplicate vertical scroll regions likely.
- The composer remains a four-column grid—auto, minmax(0, 1fr), auto, auto—without a dedicated narrow-screen toolbar wrap. At tight content widths or high zoom, attachment/send controls squeeze the textarea.
- There is no body-level horizontal-scroll escape hatch needed in a good design, but fixed minimum heights and competing width rules make clipping more likely than graceful reflow.

### Interaction problems

- loadInit(false) runs initially, after sends, and from manual refresh. No automatic polling exists.
- Most mutations return a complete thread and call renderThread(), which replaces the whole message list and forces a bottom-oriented render. Reaction, save, pin, edit, delete, and attachment upload all do more UI work than the affected message requires.
- Sending an attachment first creates a message and then uploads each selected file sequentially. A failed upload can leave an empty attachment-only message or a partially attached message, with no per-file retry/progress contract.
- Search uses debounce timers but no AbortController, request sequence, or stale-response guard. A slower earlier response can overwrite a newer query.
- The composer silently ignores an empty submission and relies mostly on toasts for failures; it lacks persistent inline validation and partial-upload recovery.

### Data / API problems

- The live schema is incomplete, and requireMessagingSchema() turns optional enhancement absence into total module failure.
- The error message references two enhancement patches that are not present anywhere in the repository.
- The current UI calls transitional legacy aliases rather than the versioned api/v1 aliases.
- getMessages() loads as many as 500 messages, and the context panel derives files/items/saved sections from that same bounded payload. UI labels can look like complete totals when they are only the loaded slice.
- shareContext() creates a message and then writes the entity reference. Without a transaction, a context-write failure leaves an ordinary unlinked message.

### Permission problems

- Attachment downloads through ProjectManagementMessagesApiController::downloadMessageAttachment recheck thread access, but direct files beneath /files/users bypass that controller. The Apache directory index proves the hierarchy is exposed.
- Project source access checks owner/active project membership and deleted_at, but not archived/cancelled lifecycle status or a more granular project-role messaging rule.
- togglePinnedMessage() uses the broad messages.send permission; it does not require a channel-moderation/manage capability.
- ProjectManagementCollaborationService::linkMessageToWorkItem() verifies that the caller can view the message and access the work item, but it does not require sender ownership, messages.send, or channel-management authority before changing the message context.
- erpUsersByIds() resolves identities for stored IDs without consistently filtering current ERP active/module status. Stale identities can remain visible as member/mention candidates through PMS relations.

### Performance problems

- getInitialData() calls direct-thread decoration plus Team and Project channel enumeration and summary counts. Team/project enumeration performs per-source thread lookups; thread summaries perform repeated access/source queries.
- getThread() loads up to 500 messages and writes read state. Every mutation that returns getThread() repeats that work.
- Message-associated attachments, mentions, saves, pins, and reactions are bulk-loaded—a positive design—but entity contexts are then re-resolved one by one, producing an N+1 pattern across shared cards.
- Collaboration share options call the full message initialization path, and the Work Item link picker can load 250 records into a plain select.

### Technical debt

- One large view owns layout, state, rendering, and interaction behavior.
- Two style generations coexist instead of one tokenized component layer.
- Legacy and canonical route aliases coexist with the UI on the legacy family.
- There are no database FKs for the installed message tables; delete correctness depends on every code path cleaning every enhancement record.
- Worker-dependent features exist without a verifiable scheduler/health status.

## 5. DMs Audit

### List

The direct list has avatar/initials, participant name, preview, timestamp, unread state, selection state, and client-side filtering. New-DM search is ERP-backed and restricts results to active ERP users with active project_management module access. It does not create PMS-local identities.

### Header

The header provides avatar, name, search, details, source/more actions as applicable. It correctly avoids fake voice/video controls. The direct subtitle is generic; role/title is not populated even when ERP profile data may be available.

### Conversation

Membership is explicit and the active member rows control access. The presentation supports body, attachments, mentions, shared cards, edit/delete, reactions, save, pin, reminders, and reply metadata when the runtime schema is complete. Reply chains remain flat.

### Context

The current panel presents generic identity/members/files/items/pins sections. It does not provide the target DM-specific role/title, shared projects, or shared Teams. Shared-file/item collections are derived from the up-to-500-message payload rather than dedicated totals/pagination.

### Permissions

ProjectManagementMessagingModel::canAccessThread() rejects arbitrary direct thread IDs unless the caller is an active member. Saved/reminder/scheduled operations are current-user scoped and recheck conversation access. Direct access control is one of the strongest parts of the implementation.

### Missing pieces

- Role/title from the authoritative ERP identity source.
- Real shared-project/shared-Team summaries.
- Thread side panel and reply counts.
- Automatic unread refresh.
- Optional presence must remain absent until backed by real presence data.

## 6. Teams Audit

### List

The Team tab enumerates Teams for which the user is the lead or an active member, ensures/locates a channel, and shows a channel row with preview/unread metadata. Per-Team thread lookup makes initialization scale linearly with accessible Teams.

### Header

The title and Team channel labeling exist. Member count is derived from mentionables rather than a dedicated active-member summary, and channel/access type is not expressed clearly enough.

### Conversation

The Team channel uses the same message renderer and composer as other sources. Team mentions and Team context sharing are supported.

### Context

The panel can show members, shared files, pinned messages, linked PMS items, and an Open Team action. It does not reliably provide Team Lead, linked projects, access type, or real upcoming meetings in the target order.

### Permissions

Access requires an active Team and active lead/member relationship. A removed member loses source access on the next server check. This is server-side, not merely hidden UI.

### Missing pieces

- Dedicated Team summary endpoint/data: lead, active member total, linked projects, channel type.
- Real meeting summary only when meeting access and real records exist.
- Scalable member picker and channel initialization.
- Separate thread/details surface management at narrower widths.

## 7. Projects Audit

### List

The Project tab enumerates accessible projects and locates/ensures their message channels. Rows carry title/code/preview/unread information. The per-project lookup pattern is not suitable for large portfolios.

### Header

Project name/code and an Open Project action are available. Status, owner, and a reliable member count are not presented as first-class header data.

### Conversation

The common renderer supports attachments, message actions, PMS cards, and message-to-work/comment workflows. Project discussions are not a duplicate backend; they use the same message threads.

### Context

The current generic panel lacks the required Project hierarchy: owner, lifecycle status, current milestone, optional sprint/release, Work Item summary, and recent activity. The Create Work Item action is available through collaboration flows but is not shaped as a clearly permission-aware Project quick action in the context rail.

### Permissions

The source check allows the Project owner or an active pm_project_member and rejects deleted projects. It does not reject archived/cancelled projects and does not enforce a granular project-role messaging permission beyond the global messages view/send capability.

### Missing pieces

- Explicit archived/cancelled channel policy.
- Project-role messaging decision and tests.
- Dedicated, permission-filtered Project context summary.
- Paginated channel/list queries rather than per-project initialization work.

## 8. Message Row / Thread Audit

renderMessages() in app/Views/ProjectManagement/pages/messages.php:838 is the central row renderer.

Current strengths:

- Sender avatar/initials, sender name, timestamp, edited marker, body, mentions, attachments, shared cards, reactions, and saved/pinned state are represented.
- Edit and delete are limited server-side to the sender.
- Actions are primarily revealed contextually rather than permanently filling every row.
- Delete uses the page's custom openConfirm() at line 732, not window.confirm().

Current gaps:

- parent_message_id is storage metadata, not a real thread experience. Replies render in chronological main-stream order.
- There is no server-provided reply_count summary, root-with-replies query, focused thread endpoint, or load-more contract.
- There is no desktop Thread Sheet/right panel or mobile focused-thread view.
- Whole-list replacement after reaction/save/pin/edit/delete causes unnecessary layout work and can move the reader.
- Copy-link/jump behavior is not established as a durable canonical URL contract for every message.
- Keyboard discovery/focus behavior for hover actions and menus needs explicit testing and improvement.

Recommended contract for the rebuild:

- Main timeline returns root messages plus reply_count and a small last-reply summary.
- Thread endpoint returns the root plus paginated replies.
- Desktop allows either Context or Thread in the secondary rail; it must not force two permanent right rails.
- Mobile opens a dedicated full-width thread view with its own composer.
- Local row patches update reactions/save/pin/edit state without replacing the timeline.

## 9. Composer Audit

### Text and send

The composer provides a multiline textarea and send button. It tracks reply state and scheduled editing state. The send button is disabled during the main request. Empty submit is silently ignored rather than explained inline.

### Attachments

The UI accepts up to five files and the controller enforces non-empty files, a 10 MB maximum, allowed extensions, and a server-generated storage name. The uploader identity is server-resolved. However, send() at messages.php:958 first creates the message and then uploads files sequentially. There is no atomic draft/commit, progress, retry, or cleanup handshake.

### Mentions and emoji

The mention popup filters current thread mentionables and caps the visible list. It is a custom Popover pattern; focus management and async search scalability are limited. Emoji/reactions are implemented as controlled allowed values rather than arbitrary markup.

### PMS sharing

Share PMS Item is implemented through collaboration context/share-options endpoints. The picker is in the shared global script, not cleanly encapsulated with the Messages page. Message creation and context attachment are not transactional.

### Scheduled messages

The composer exposes persisted scheduling only because a backend model/command exists. Attachments are not schedulable. The UI mentions worker dependence but cannot tell whether a worker is healthy.

### Validation and native dialogs

The Messages view contains no alert(), confirm(), or prompt() calls. It uses openConfirm(), PMS toasts, and custom modal markup.

The shared ProjectManagementAssets/js/project-management.js still contains native dialogs, but the identified calls are unrelated to Messages:

- line 927: prompt for saved-view name
- line 944: confirm saved-view deletion
- lines 3003 and 3461: confirm discussion-post deletion
- line 4899: confirm project member removal
- lines 6690, 6740, and 6747: custom-field/project lifecycle prompt/confirm flows

Those global-shell occurrences should be addressed in their owning features, not folded into the Messages rebuild.

## 10. Context Panel Audit

The context rail is collapsed by default through state.detailsOpen = false at messages.php:703. setDetails() at line 817 controls the rail. The second CSS layer changes it to an absolute Sheet-like overlay below 1,120 container pixels and to a full-width surface below 680 pixels. That product direction is correct.

The content contract is not yet context-aware enough:

| Conversation | Current state | Required improvement |
|---|---|---|
| DM | Generic identity, inferred members, files/items | Add authoritative title/role, shared projects, optional shared Teams; keep presence absent |
| Team | Generic identity/members/files/items/pins | Add Team Lead, access type, linked projects, real meetings, Open Team |
| Project | Generic identity/members/files/items/pins | Add owner/status, milestone, optional sprint/release, Work Items, permission-aware actions |

Specific issues:

- “Members” combines mentionables and the current user rather than consuming a dedicated source summary.
- Shared files/items are selected from the current maximum-500 message payload and typically sliced to a small number. They are not complete counts.
- Stored entity snapshots are not exposed after access loss, which is secure, but restricted cards need a clearer inaccessible/deleted state.
- Inactive ERP users referenced by active PMS membership can still be resolved by erpUsersByIds().
- Desktop Context and the future Thread surface need one shared secondary-rail controller to avoid width conflict.

## 11. Saved / Pinned / Reactions / Scheduled / Reminders Audit

All five feature families are present in code and UI, but three are currently unavailable because the live schema is incomplete.

| Feature | Routes / API | Table | Permission and runtime finding | UI finding |
|---|---|---|---|---|
| Saved | GET messages/saved; POST messages/save/{id} | pm_message_saves (**missing**) | Private to brand/current user; thread access is revalidated; inaccessible rows are skipped | Saved modal and exact message focus/jump exist, but entire module is blocked |
| Pinned | POST messages/pin/{id}; thread payload | pm_message_pins (**missing**) | Conversation-scoped; access rechecked; broad messages.send permission is too weak for moderation | Pinned strip/details representation exists |
| Reactions | POST messages/reaction/{id} | pm_message_reactions (**missing**) | Allowed reaction map and per-user toggle intent; counts rebuilt from rows | Full thread is refetched/rerendered after toggle |
| Scheduled | list/create/update/cancel messages/scheduled routes | pm_scheduled_messages | Private current-user management; dispatch rechecks ERP access, permission, and thread at delivery; locks and stale recovery exist | Persisted management UI; attachments unsupported; worker health unknown |
| Reminders | list/set/cancel messages/reminders routes | pm_message_reminders | Private user+message; delivery rechecks access; notification deep-links to thread/message | Pending/cancel/reschedule UI exists; worker health unknown |

Deleted-message cleanup explicitly removes attachments, mentions, reactions, saves, and pins. It does not clearly remove or reconcile reminders and context references. Because no FKs were found, stale enhancement records remain possible if any explicit cleanup path is missed.

app/Commands/ProjectManagement/DispatchMessagingDue.php calls ProjectManagementMessagingModel::dispatchDueMessaging(). No registered Windows Scheduled Task or repository scheduler invocation for this command was found. If the dispatcher is not running:

- scheduled messages remain pending and do not send;
- reminders remain pending and do not notify;
- the UI has no runtime health signal beyond explanatory copy and row status.

## 12. PMS Entity Sharing Audit

ProjectManagementMessageContextModel supports:

- project
- work_item
- milestone
- meeting
- meeting_action
- sprint
- release
- document
- timesheet
- comment

This covers every requested target type and adds useful meeting-action, timesheet, and comment references.

Strengths:

- Cards are references, not duplicated domain records.
- messageContexts() re-resolves the underlying entity using current authorization.
- When access is lost, it returns a generic restricted card rather than an old snapshot containing sensitive values.
- Deep links are built from the current resolved entity and use PMS routes.
- Message-to-Work Item and message-to-Comment conversion delegate to the normal domain creation paths.

Gaps:

- shareContext() sends the message and attaches the context in separate writes. There is no transaction/compensation.
- linkMessageToWorkItem() can change a message's context with view access to the message plus work-item access; it lacks a message mutation permission.
- Cards are visually generic. Work Item, Project, Milestone, Meeting, Document, Sprint, and Release need compact type-specific metadata without copying entire records.
- Share options call the full messaging initialization path, increasing cost and coupling the picker to the failing schema guard.
- Deleted and access-restricted states should be distinguished without leaking prior field values.

## 13. Responsive / Scaling Audit

### Concrete selector evidence

| Selector / location | Current rule | Risk |
|---|---|---|
| messages.php:3, .pm-messages-page | height calc(100vh - 118px); min-height 640px; overflow hidden | Short/zoomed Windows viewport can exceed available shell space |
| second style layer, .pm-messages-page | height calc(100vh - 104px); min-height 620px; container-type inline-size | Competes with the first height contract |
| messages.php:450, 680px container | height calc(100vh - 86px); min-height 560px | Third shell-height assumption |
| messages.php:9–10, .pm-msg-layout | 300px + flexible + optional 310px | First fixed-column generation remains in cascade |
| second .pm-msg-layout rules | 268–300px list and 296–324px details ranges | More adaptable, but still layered on the older definitions |
| messages.php:436–463 | container queries at 1,120/820/680px | Correct mechanism for fixed-sidebar shells |
| earlier media rules around line 194 | viewport media behavior also remains | Viewport and container decisions can disagree |
| .pm-msg-nav-scroll / .pm-msg-message-list / .pm-msg-details-scroll | independent overflow regions | Intended pane scrolling becomes nested when page height is wrong |
| .pm-msg-composer | four-column grid | Controls can squeeze the textarea at high zoom/narrow content width |
| .pm-msg-message-row | max-width changes from 82% to 92%/96% | Wide conversations lack a stable reading-width token |

### Desktop

Retain a container-responsive list + conversation + optional secondary rail. Use one calculated content block size inherited from the shell rather than several 100vh subtractions. Cap the reading column independently of bubble width. The secondary rail should display Context or Thread, not both.

### Tablet

Use list + conversation. Context/Thread should be a modal Sheet over the conversation. The current 1,120px container transition is directionally correct, but it needs one CSS source and focus-managed JavaScript.

### Mobile

The current 680px container rules already hide the list when chat is open and make details full width. Preserve that navigation model. Add explicit browser history/back behavior, thread view state, composer toolbar wrap, safe-area padding, and scroll-position preservation.

### Windows/browser scaling

At 125%–200% scaling, the effective CSS content width/height shrinks while the PMS shell remains present. Container queries respond to width, but the 560–640px page minimum heights and fixed 100vh offsets do not respond to shell geometry. The rebuild should use shell-owned available height, min-height: 0 through the flex/grid ancestor chain, and one scroll owner per pane. Do not use CSS zoom or transform scaling.

## 14. Shadcn Reference Mapping

These are interaction references only. No React, Tailwind, npm, shadcn CLI, or copied shadcn source is recommended.

| PMS Messages area | Current implementation | Useful shadcn reference | PHP / Vanilla JS implementation |
|---|---|---|---|
| Scope tabs | Three custom buttons | Tabs | Server-render tablist/tab buttons; aria-selected, roving keyboard focus, JS panel/filter state |
| Confirm/edit utility | Custom pm-msg-modal/openConfirm | Dialog | Existing PMS modal tokens plus focus trap, Escape, labelled title/body, focus restoration |
| Context panel | Desktop rail/absolute overlay | Sheet | One secondary rail on desktop; fixed/inert overlay on tablet with focus management |
| Mobile thread/context | Full-width absolute details | Drawer / Sheet | Full-screen PMS surface with header/back action; optional bottom drawer only for short actions |
| Message “More” | Custom details/menu pattern | Dropdown Menu | Button-triggered positioned menu; arrows/Escape/outside click; permission-filtered items |
| DM/entity/work picker | Modal lists/plain select | Command | Search input + async results + keyboard active descendant; debounced/cancelled request |
| Pane scrolling | Native overflow regions | Scroll Area | CSS overflow:auto with min-height:0, scrollbar-gutter, and exactly one owner per pane |
| User identity | pm-msg-avatar | Avatar | Existing avatar/photo fallback; initials only from real ERP identity |
| Unread/status/type | Custom count chips | Badge | Existing PMS compact badge token; accessible text, not color alone |
| Panel boundaries | Border declarations | Separator | Existing --pm-border one-pixel divider token |
| Icon labels | title attributes in places | Tooltip | PMS tooltip triggered by hover and focus; retain aria-label |
| Mentions/reactions | Positioned custom menus | Popover | Anchored page-scoped popup; focus return, collision handling, Escape |
| Message context actions | More-menu actions | Context Menu | Same menu command model; support keyboard menu key, do not make right-click the only access |
| Composer | Custom textarea/grid | Textarea | Existing form tokens; auto-grow, Enter/Shift+Enter policy, inline errors |
| Actions | pm-btn | Button | Preserve existing variants; add busy/disabled/pressed semantics |
| Initial/thread loading | Text “Loading...” | Skeleton | PMS neutral skeleton rows respecting reduced motion |
| No list/no messages | Text/dashed placeholders | Empty | Icon, concise explanation, one valid next action |
| Fetch/access errors | Toast plus generic empty panel | Alert / Toast | Persistent inline Alert for blocking state; Toast for completed transient actions |
| Context sections | Always-rendered sections | Collapsible | Native button/region state, persisted per conversation if useful |
| Desktop widths | Fixed grid ranges | Resizable Panels, optional | Defer until stable; later add pointer/keyboard separator and persisted bounded width without a library |

## 15. Security / IDOR Findings

Scope is limited to Messages and its shared-card/attachment paths.

| Severity | Finding | Evidence and impact | Required disposition |
|---|---|---|---|
| **Critical** | Direct message attachment bytes can bypass conversation authorization | PMS_Storage::root() resolves to the document-root files area; uploaderKey() creates users/{factor_user_id}/pms/messages/{thread}/attachments/...; unauthenticated /files/users/ returned an Apache directory index | Store outside public root or deny all direct HTTP access at the web-server boundary; serve only through the authorized controller |
| High | Project lifecycle is not enforced | canAccessThread() checks owner/active project membership and deleted_at, not archived/cancelled | Define read-only/denied policy and enforce it server-side for read/send |
| Medium | Pin authority is too broad | togglePinnedMessage uses general messages.send rather than a moderation/manage rule | Adopt explicit channel pin policy; preserve own-save as private |
| Medium | Link-to-work mutation lacks message mutation authority | ProjectManagementCollaborationService::linkMessageToWorkItem() requires message view and entity access, not sender/send/manage | Require a defined message/link permission |
| Medium | App-only referential cleanup | No FKs found; delete cleanup does not clearly cover reminders/context rows | Reconcile constraints or comprehensive cleanup plus regression tests |
| Low/Medium | Stale identity exposure | erpUsersByIds() can return referenced ERP users without consistent current active/module filtering | Filter interactive mention/member lists; retain minimal audit identity only where required |

Verified strengths:

- Authentication and ERP context are required by the API base/controller path.
- project_management.messages.view and messages.send checks are server-side.
- An arbitrary direct thread ID is rejected unless the caller is an active participant.
- Removed Team members lose access because Team source membership is rechecked.
- Attachment uploader identity is taken from the authenticated server context, not the request.
- Controller-based attachment download calls getAttachment(), which rechecks thread access.
- Private saves, reminders, and scheduled rows are scoped to current brand/user and conversation access is revalidated.
- Shared PMS cards re-resolve live entity access and do not expose stored snapshots after access loss.

## 16. Polling / Non-WebSocket Runtime Findings

### Current state

- Polling interval: **none**.
- Active-page restriction: not applicable because there is no automatic polling.
- Hidden-tab pause/reduction: absent.
- Overlap prevention: absent.
- Initial refresh: loadInit(false) at messages.php:1034.
- Manual refresh: loadInit(true) from the toolbar.
- After send: the returned thread is rendered, then loadInit(false) refreshes all lists/counts.
- Unread accuracy: stale until initialization, manual refresh, thread open, or another local action.
- Thread refresh: complete up-to-500-message response; no after_id cursor/delta endpoint.
- Local action behavior: send/edit/delete/reaction/save/pin receive full thread payloads and rerender it.

### Recommended short-term non-WebSocket behavior

1. Add a lightweight conversation-summary endpoint with updated_at/unread cursors and poll it every 15–30 seconds only while the Messages page is visible.
2. Poll the active thread every approximately 5 seconds using after_message_id/after_updated_at, increasing the interval when idle.
3. Stop or reduce polling when document.hidden is true; perform one catch-up request on visibility restoration.
4. Use AbortController plus a monotonically increasing request sequence so old searches/polls cannot overwrite newer state.
5. Do not start a new request while the same resource is in flight.
6. Apply send/reaction/save/pin/edit/delete changes locally, then reconcile with a small response rather than a full thread.
7. Paginate older messages and preserve scroll anchoring when prepending.
8. Return unread/count deltas with summary polling rather than recalculating every accessible source on each client tick.

This is sufficient for the near term. WebSockets should remain deferred.

## 17. Error / Loading / Empty State Findings

| State | Current behavior | Assessment / target pattern |
|---|---|---|
| Initial loading | Text loading placeholder | Visually weak; use PMS Skeleton rows |
| No conversations | Per-tab empty copy | Present; add one permission-valid next action |
| No selected conversation | Central empty state | Present and appropriate |
| No messages | Empty message state | Present; improve first-message action if can_send |
| Inaccessible conversation | Generic fetch failure/toast | Missing a distinct persistent Alert and safe return to list |
| Deleted conversation/entity | Shared context can become restricted; thread error is generic | Distinguish deleted from inaccessible without leaking data |
| Initial schema 503 | “Messages unavailable” toast and empty panel | Too generic for operators; user-safe error plus logged correlation/health detail |
| Failed fetch | Toast plus some inline replacement | Inconsistent; blocking failures need retry Alert |
| Attachment upload failure | Send promise rejects after message may exist | Inconsistent state; show per-file failure/retry and message state |
| Send failure | Toast; button re-enabled | Acceptable baseline; preserve draft and show inline error |
| Offline/network failure | Generic fetch failure | Missing offline banner, retry, and connectivity recovery |
| Scheduled/reminder worker unavailable | Static explanatory copy only | Missing health/last-dispatch signal |
| Search with no result | Generic empty list | Differentiate no data from no match |
| Thread loading | Text placeholder | Use compact message Skeleton; do not clear an existing readable thread prematurely |

Use Dialog only for decisions or editing, Toast for completed transient feedback, Alert for persistent blocking/access/network state, Skeleton for initial/transition loading, and Empty for a valid zero-data state.

## 18. Performance Findings

| Severity | Finding | Evidence | Practical remediation |
|---|---|---|---|
| High | Unpaginated 500-message thread payload | getMessages() at ProjectManagementMessagingModel.php:1532; focus/search also bounded to 500 | Cursor pagination, initial recent page, load older, message delta |
| High | Whole thread returned after mutations | send/update/delete/save/pin/reaction/attachment model responses call getThread() | Return changed message/aggregate/count only |
| High | Initial list/source N+1 | getInitialData() line 31 calls Team/Project enumeration and summary counts; per-source thread/access decoration follows | Set-based channel query and lightweight summaries |
| High | Shared-context N+1 | Message relation rows are bulk loaded, but each entity context is live-resolved individually | Group by type/ID and batch resolvers |
| Medium/High | Full DOM replacement | renderThread()/renderMessages() rebuild timeline after actions | Keyed row patches and append/prepend operations |
| Medium | Read GET performs writes | getThread() loads data then markRead() at lines 250–251 | Explicit/read debounce or one idempotent last-read update |
| Medium | Context totals are loaded-slice counts | Details derives files/items from current thread payload | Dedicated paginated summary endpoints |
| Medium | Share picker initializes too much | ProjectManagementCollaborationService::shareOptions() calls getInitialData() | Purpose-built destination lookup |
| Medium | Work Item linking loads up to 250 options | Plain select in shared collaboration flow | Async command/search endpoint |
| Medium | Sequential uploads | send() uploads selected files one at a time | Draft/attachment batch contract, bounded parallelism, progress |

The main risk is not the current row count; it is that normal use grows the cost of every open and every reaction linearly while initialization also grows with Teams and Projects.

## 19. What We Should Keep

- The single canonical messaging backend under Models/ProjectManagement; do not create another.
- ERP identity as the authoritative user source; do not add PMS-local identities.
- Server-side direct participant, Team membership, and Project membership checks.
- Separate thread, message, attachment, mention, context, reaction, save, pin, reminder, and scheduled-message concepts.
- The allowed reaction map and current-user toggle semantics.
- Private saved-message/reminder/scheduled ownership and delivery-time access revalidation.
- Live shared-entity re-resolution and generic restricted cards after access loss.
- Controller-mediated download design, after storage is made non-public.
- Existing PMS theme tokens, Lucide icons, Outfit font, light/dark shell, pm-btn/avatar/badge primitives, and PMS toast/modal vocabulary.
- Container-query direction and mobile list-to-conversation navigation concept.
- Collapsed-by-default Details behavior.
- Existing domain services for Work Item/comment creation.
- Dispatcher locking/stale-recovery logic, after it has an observable scheduler.

## 20. What We Should Rebuild

1. Consolidate the two inline CSS generations into one Messages component layer with shell-owned height and container-responsive 3→2→1-pane behavior.
2. Split the page script conceptually into state/API, conversation list, timeline, composer, secondary rail, and modal/picker modules while remaining Vanilla JS.
3. Rebuild message rendering around root rows, reply counts, a focused Thread surface, and local row updates.
4. Rebuild the composer as a responsive Textarea + wrapping toolbar with attachment previews, progress/retry, inline validation, mentions, sharing, and scheduling.
5. Replace generic Details data with permission-filtered DM/Team/Project summaries.
6. Replace plain/large pickers with accessible async Command-style search surfaces.
7. Introduce Skeleton/Empty/Alert/Toast state rules and focus-managed Dialog/Sheet behavior.
8. Add paginated/delta API contracts and adaptive non-WebSocket polling.
9. Move attachment bytes behind an actual private storage boundary.

## 21. What We Should Defer

- WebSockets, Server-Sent Events, Redis, and presence infrastructure.
- Voice/video call controls.
- Fake online indicators.
- AI summaries, suggested replies, or automated message classification.
- External chat bridges such as Slack/Teams/WhatsApp.
- Rich-text/WYSIWYG editing beyond safe multiline text and supported references.
- Resizable desktop panels until the fixed layout, accessibility, and persistence model are stable.
- Typing indicators and read receipts beyond the current conversation unread/read model.
- Reactions or collaboration features not backed by explicit server rules and installed schema.

## 22. Recommended Messages UI Architecture

    MessagesPage
    ├── ScopeTabs: DMs | Teams | Projects
    ├── ConversationList
    │   ├── scope-aware search/filter
    │   ├── virtual/paginated conversation rows
    │   └── unread/preview/timestamp state
    ├── ConversationWorkspace
    │   ├── context-aware header
    │   ├── pinned summary strip
    │   ├── paginated root-message timeline
    │   └── Composer
    └── SecondarySurface
        ├── ContextPanel
        └── ThreadPanel

Behavior:

- Desktop: list + conversation; optional SecondarySurface contains either Context or Thread.
- Tablet: list + conversation; SecondarySurface opens as an accessible Sheet.
- Mobile: list and conversation are separate full-width states; Context and Thread are focused full-width Sheets/pages; browser/back state returns predictably.
- Conversation state has one normalized store for rows, active thread, unread counts, message entities, secondary-surface mode, draft, uploads, and request versions.
- Initial APIs are lightweight: conversation summaries, recent root messages, source context summary. Older replies/files/items are requested only when their surface opens.
- Page-specific PHP/Vanilla JS/CSS remains inside the existing PMS shell and consumes current theme/control primitives.

Recommended API evolution:

- GET messages/conversations?type=&cursor=&q=
- GET messages/thread/{id}?before_id=&limit=
- GET messages/thread/{id}/changes?after_id=&updated_after=
- GET messages/message/{id}/replies?cursor=
- GET messages/thread/{id}/context-summary
- Mutation responses return the changed entity plus affected aggregates, not a complete thread.

These may replace or coexist temporarily with the current controller methods; they should remain in the existing controller/model family.

## 23. Phase-by-Phase Remediation Plan

### Blocking prerequisite — runtime integrity

This must finish before UI acceptance work:

- Recover/reconstruct source-controlled definitions for pm_message_reactions, pm_message_saves, and pm_message_pins, including uniqueness, indexes, cleanup/FK decisions, precheck, verification, and rollback. Do not silently bypass requireMessagingSchema().
- Move message attachment storage outside the document root or install a verified deny-all web-server boundary before any real attachment is accepted.
- Define archived/cancelled Project channel behavior and fix link/pin authority.
- Add a runtime smoke test proving init, thread, send, reaction, save, pin, attachment authorization, schedule, and reminder behavior.

### Phase 1 — UI Foundation

Outcomes:

- Preserve the PMS shell/theme and consolidate Messages styling into one page-scoped component contract.
- Establish a shell-height-safe, container-responsive 3→2→1 layout with one scroll owner per pane.
- Normalize page state and request sequencing; add abort/stale-response protection.
- Implement accessible Scope Tabs, Dialog, Sheet, menu, Skeleton, Empty, Alert, and Toast states using existing PHP/Vanilla JS/CSS.
- Keep current feature entry points; do not remove scheduled/reminder/sharing capabilities.

Most likely Phase 1 files:

- app/Views/ProjectManagement/pages/messages.php
- ProjectManagementAssets/css/project-management.css
- ProjectManagementAssets/js/project-management.js

If page assets are split instead of retained inline, add:

- ProjectManagementAssets/css/messages.css
- ProjectManagementAssets/js/messages.js
- the existing PMS page asset-loader/view that includes those files

### Phase 2 — Thread + Composer

Outcomes:

- Add root-message pagination, reply_count, focused Thread panel, mobile thread view, and scroll anchoring.
- Return small mutation payloads and patch affected rows locally.
- Rebuild composer toolbar/wrapping, Enter/Shift+Enter policy, inline validation, drafts, attachment preview/progress/retry, mention picker, emoji/reaction picker, share action, and schedule action.
- Add adaptive active-page summary/thread polling with visibility and overlap controls.

Primary backend files:

- API/V1/ProjectManagement/ProjectManagementMessagesApiController.php
- app/Models/ProjectManagement/ProjectManagementMessagingModel.php
- app/Config/ProjectManagementRoutes.php

### Phase 3 — PMS Context

Outcomes:

- Deliver separate DM, Team, and Project context-summary contracts.
- Add permission-filtered members, pins, shared files/items, shared projects/Teams, Team lead/linked projects/real meetings, and Project owner/status/milestone/optional sprint-release/Work Items.
- Make entity sharing atomic or compensating; batch current entity resolution.
- Replace large selects with async Command-style pickers.

Primary backend files:

- API/V1/ProjectManagement/ProjectManagementCollaborationApiController.php
- app/Services/ProjectManagement/ProjectManagementCollaborationService.php
- app/Models/ProjectManagement/ProjectManagementMessageContextModel.php

### Phase 4 — Production Hardening

Outcomes:

- Verify private attachment storage and authorization with direct-URL negative tests.
- Install and observe the due-message dispatcher; expose last successful run/health to operators and safe status to users.
- Add database integrity, cleanup, IDOR, lifecycle, pagination, race, offline, accessibility, 125%–200% scaling, and mobile regression tests.
- Measure query counts/payload size/DOM size and establish operational limits.
- Remove transitional legacy route use after clients migrate to one documented API family.

## 24. Files Likely To Change

Existing files:

- app/Views/ProjectManagement/pages/messages.php
- ProjectManagementAssets/css/project-management.css
- ProjectManagementAssets/js/project-management.js
- API/V1/ProjectManagement/ProjectManagementMessagesApiController.php
- API/V1/ProjectManagement/ProjectManagementCollaborationApiController.php
- app/Models/ProjectManagement/ProjectManagementMessagingModel.php
- app/Models/ProjectManagement/ProjectManagementMessageContextModel.php
- app/Services/ProjectManagement/ProjectManagementCollaborationService.php
- app/Services/ProjectManagement/ProjectManagementStorageService.php
- app/Config/PMS_Storage.php
- app/Commands/ProjectManagement/DispatchMessagingDue.php
- app/Config/ProjectManagementRoutes.php
- app/Controllers/ProjectManagement/ProjectManagementBaseController.php, only if page-specific asset inclusion requires it

Likely new page-scoped assets:

- ProjectManagementAssets/css/messages.css
- ProjectManagementAssets/js/messages.js

Likely new schema-reconciliation package, following the repository's current precheck/apply/verify/rollback convention:

- database/pms_messaging_reconciliation/01-precheck.sql
- database/pms_messaging_reconciliation/02-apply.sql
- database/pms_messaging_reconciliation/03-verify.sql
- database/pms_messaging_reconciliation/04-rollback.sql

Likely new regression coverage:

- tests/pms/messages/PMSMessagesRuntimeTest.php
- tests/pms/messages/messages-ui.test.js, if the repository's existing JS test harness is selected

The SQL and test paths above are recommendations only; no such files were created in this audit.

## 25. SQL Required?

**BACKEND SCHEMA WORK REQUIRED**

Reason:

- Three tables that ProjectManagementMessagingModel treats as mandatory are absent from the live database.
- The missing tables block the complete Messages init path, not only their individual buttons.
- The runtime exception references migrations that are absent from source control.
- The installed message tables have no detected foreign keys, so cleanup/integrity rules need an explicit decision.

The required work should be a controlled reconciliation package with precheck, apply, verify, rollback, uniqueness/index definitions, and compatibility with existing partial installations. This audit does not generate that SQL.

## 26. Final Recommendation

Fix the runtime integrity boundary first: restore the missing reactions/saves/pins schema from a reviewed source-controlled migration and make attachment storage non-public. Add smoke tests that prove the initialized module and attachment IDOR boundary before accepting any visual work.

Then begin Phase 1 as an incremental Vanilla JS/CSS rebuild inside the existing PMS shell. Consolidate the duplicate styles, make the layout container-responsive, introduce accessible PMS equivalents of Tabs/Dialog/Sheet/Skeleton/Alert, and normalize request state without removing current features.

Phase 2 should address the largest product and scalability gap together: root-message pagination, a real Thread surface, a resilient composer, small mutation responses, and visibility-aware non-WebSocket polling. Phase 3 can then add rich, permission-filtered DM/Team/Project context. Phase 4 makes the dispatcher, schema integrity, storage security, performance, and accessibility observable and regression-tested.

Do not install shadcn, React, Tailwind, npm dependencies, WebSockets, Redis, or a second messaging backend.
