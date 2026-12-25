# Recruitment Offer-to-Onboarding Implementation

**Implemented:** 26 July 2026  
**Scope:** Recruitment offer, onboarding, readiness, and Employee Master handoff  
**Runtime target:** PHP 7.4.33, CodeIgniter 4, MySQL, Vanilla JavaScript, Lucide

## Status

The active Recruitment implementation now has one governed code path from offer drafting through an immutable Employee Master conversion handoff. The implementation is present, but the review-only schema has not been applied. Therefore, governed write-path end-to-end acceptance remains pending migration approval and disposable fixture execution.

No product SQL was executed and no product rows were created, updated, or deleted.

## Safety checkpoint

- Folder: `writable/backup/recruitment-offer-onboarding-20260726-141206`
- ZIP: `writable/backup/recruitment-offer-onboarding-20260726-141206.zip`
- ZIP SHA-256: `B9EAC8EFEB722BF0A436D7CD0DA99F28AF9051F4C6A80D8BC262C78A7892578D`
- Repository state: no Git metadata was available at the workspace root, so a focused timestamped file checkpoint was used.

## Active workflow

```mermaid
flowchart LR
    A["Selected application"] --> B["Offer draft"]
    B --> C["Pending approval"]
    C --> D["Approved snapshot"]
    D --> E["Immutable HTML/PDF version"]
    E --> F["Delivery attempt"]
    F --> G["Secure candidate response"]
    G -->|Accepted exact version| H["Idempotent Recruitment handoff"]
    H --> I["Authoritative onboarding record"]
    I --> J["Central readiness evaluator"]
    J -->|All gates pass| K["Immutable conversion payload"]
    K --> L["Employee Master transaction"]
    L --> M["Employee + approved seat assignment"]
    M --> N["Recruitment completion / hired state"]
```

`hrms_recruitment_handoffs` is the Recruitment transition/audit record. `hrms_onboarding_records` remains the authoritative operational onboarding case. They are linked; they are not competing onboarding authorities.

## Active route and component map

### Offers

| Concern | Active route/component |
|---|---|
| List/create/update | `GET hrms/admin/recruitment/offers`, `POST .../create`, `POST .../update` |
| Approval | `POST .../request-approval`, `POST .../approve`, `POST .../reject-approval` |
| Letter | `POST .../generate-letter`, `GET .../{offer}/preview`, `GET .../{offer}/download` |
| Delivery/lifecycle | `POST .../send`, `POST .../expire`, `POST .../cancel` |
| Candidate response | `GET hrms/public/recruitment/offer/{token}`, `POST .../{token}/respond` |
| Onboarding transition | `POST hrms/admin/recruitment/offers/handoff` |
| Controller | `API/V1/HRMS/Recruitment/SelectionOffersApiController.php` |
| Public controller | `API/V1/HRMS/Recruitment/RecruitmentPublicApiController.php` |
| Workflow/model | `OfferWorkflowService`, `OfferModel`, `OfferDocumentService`, `RecruitmentCommunicationService` |
| UI | `app/Views/Hrms/pages/recruitment/selection/offers.php` |

Compatibility aliases under the grouped Recruitment routes still delegate to the same controllers. Successful JSON envelopes and existing route names were preserved.

### Offer Template setup

The active Recruitment Setup page now supports create, edit, duplicate, enable/disable, safe preview, default template behavior, supported merge-field discovery, and merge-field insertion. Templates are brand-scoped and sanitized at save time. Preview consumes a separately sanitized server value; remote image sources, executable content, event handlers, unsafe URLs, unsafe CSS, and unknown merge fields are rejected or removed.

Editing an inactive template preserves its inactive status. A cross-brand or nonexistent update ID is rejected before the current brand's default selection can be changed.

### Onboarding

| Concern | Active route/component |
|---|---|
| Queue/detail | `GET hrms/admin/talent/onboarding` |
| Readiness | `GET .../onboarding/readiness/{onboarding}` |
| Tasks | `GET .../tasks/{onboarding}`, `POST .../tasks/update` |
| Documents | `GET .../documents/{onboarding}` plus existing DMS upload/review contract |
| Identity | `POST .../verify-efactor` |
| Acknowledgements | `GET/POST .../acknowledgements/*` |
| Handovers | `GET/POST .../assets/*` (operational onboarding tracking only) |
| Approval/conversion | `POST .../ready`, `POST .../convert-employee` |
| Controller | `API/V1/HRMS/HRMSTalentApiController.php` |
| Canonical services | `RecruitmentOnboardingWorkflowService`, `RecruitmentReadinessService` |
| Authoritative case model/UI | `HRMSTalentModel`, `app/Views/Hrms/pages/talent/onboarding.php` |

Older Talent offer/onboarding methods remain compatibility entry points and delegate to the canonical Recruitment services. No second onboarding table or UI was introduced.

## Enforcement implemented

### Offer governance

- Same-brand candidate, application, job, position, and seat lineage is validated server-side.
- Employee Master vacant seats are consumed; Recruitment does not create headcount, positions, or seats.
- Seat availability is rechecked with a database lock and active-offer claims are considered.
- Active duplicate offers are rejected unless the existing authorized override is present.
- Material changes return an offer to draft/approval behavior.
- Approval captures material terms and template snapshots; final HTML hash and immutable version bind generation and sending to the approved content.
- Public response links use random single-purpose token hashes, expose no internal IDs, and are consumed atomically.
- Acceptance records acknowledgement of the exact final snapshot.
- Delivery status follows the actual communication result. Failures remain retryable and do not become false success.
- Exceptions are logged internally; public/API errors do not disclose filesystem/database exception detail.

### Onboarding governance

- Start Onboarding is accepted-offer-only and idempotent by brand and offer.
- Reopening an existing case idempotently ensures configured tasks, documents, acknowledgements, and handover tracking exist.
- Document reads and Recruitment attachment/synchronization paths validate onboarding ownership and current brand.
- Required documents must be verified, not merely uploaded.
- Required acknowledgement records preserve exact generated content. Generation alone is not acceptance.
- Acknowledgement waiver/not-applicable actions require the waiver permission and audited reason.
- Handovers distinguish planning from completed/activated evidence. Recruitment does not create Asset Management inventory ownership.
- Required pre-joining tasks and handovers block readiness; configured post-joining/deferred items are evaluated explicitly.
- Identity verification requires the exact active Factor ID, email, and mobile match and rechecks the authoritative identity source.
- Duplicate, inactive, mismatched, unavailable, or already-linked identities block conversion.

### Central readiness contract

`RecruitmentReadinessService` returns the overall state plus individual rules, blocker messages, recommended actions, and internal record references. It checks:

- accepted, current, immutable exact offer version;
- matching application/candidate/job/brand lineage;
- candidate acknowledgement of the exact final offer snapshot;
- joining date;
- required verified documents;
- required completed tasks;
- required resolved acknowledgements;
- required handovers or valid configured deferrals;
- authoritative current Factor/ERP identity and uniqueness;
- approved position/seat validity and availability;
- no completed conversion or blocking exception;
- readiness approval before employee creation.

The backend evaluates these rules again during conversion; the UI is not the security boundary.

## Employee Master boundary

`App\Services\HRMS\Employees\RecruitmentEmployeeHandoffService` is the Employee Master-owned integration boundary. Recruitment sends a verified immutable payload and idempotency key. The service validates identity and the approved position/seat, then uses the existing Employee profile and assignment services on the shared HRMS database transaction. Recruitment records the returned stable employee ID and marks hired/completed only after confirmed success.

No fallback creates an unverified or unassigned employee. No Employee Directory/Profile/Organization workflow or UI was changed.

The external ERP identity update uses a separate database connection and cannot participate in the MySQL HRMS transaction. This limitation is documented in the exceptions report; conversion performs pre-validation and remains retryable on failure.

## Permissions

Explicit intents are enforced for offers view/manage/approve/send, templates, onboarding view/manage, document verification, identity verification, acknowledgement management, handover management, readiness approval, conversion, waiver, and communication retry. `talent.view` is recognized only for compatible read intent and never authorizes writes. Existing legacy manage permissions remain compatibility aliases.

## Database migration

The migration is review-only:

1. Run `01-precheck.sql` and resolve every returned exception deliberately.
2. Review backups and maintenance window.
3. Run `02-apply.sql` only after approval. MySQL DDL may implicitly commit.
4. Run `03-verify.sql`; do not enable governed production actions until every required invariant passes.
5. `04-rollback.sql` is deliberately blocked with `SIGNAL` because destructive automatic rollback could discard immutable lineage. It contains explicit manual review instructions.

No SQL in this set has been executed by this task.

## Before and after

| Before | After implementation |
|---|---|
| Mutable offer rows could represent final documents | Approved material snapshot plus immutable version/hash/PDF contract |
| Offer status could imply email success | Delivery attempt/result is recorded truthfully and remains retryable |
| Public/manual response lacked exact-version acknowledgement | Atomic token response binds candidate acknowledgement to final snapshot |
| Handoff and onboarding could diverge operationally | One idempotent handoff links to the authoritative onboarding case |
| Readiness logic was distributed and bypassable | One backend evaluator governs readiness and conversion |
| Manual Factor text could appear sufficient | Authoritative exact triple match and uniqueness are required |
| Recruitment conversion called legacy creation behavior | Employee Master-owned handoff validates and creates/assigns transactionally |
| Offer Template UI lacked preview/duplicate/field discovery | Safe preview, duplicate, status controls, and approved merge fields |

## Excluded modules

Hiring Requests, Exit, Appraisals, Payroll, Attendance, Finance, Assets inventory ownership, and shared authentication were not modified. DMS and ERP issues discovered at their integration boundaries are report-only.

