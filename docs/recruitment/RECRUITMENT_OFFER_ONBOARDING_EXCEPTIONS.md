# Recruitment Offer-to-Onboarding Exceptions

**Captured:** 26 July 2026  
**Handling:** report-only; no ambiguous records were repaired

## Live data exceptions

| Exception | Count | Required review |
|---|---:|---|
| Accepted offers without Recruitment handoff | 5 | Decide whether each historical acceptance should remain legacy-only or receive an explicitly reviewed lineage mapping after migration |
| Candidate-joining onboarding cases without a matching accepted offer | 2 | Identify the approved historical source; do not guess an offer mapping |
| Duplicate onboarding cases by brand/offer | 0 | No exception |
| Offer/application/candidate/job brand or lineage mismatch | 0 | No exception |
| Existing converted identities missing stable HRMS employee ID | 0 observed | Re-run `03-verify.sql` after migration |
| Duplicate Factor identity within a brand | 0 observed | Re-run after migration and before enabling conversion |

All five accepted legacy offers lack governed position/seat/final snapshot lineage because the reviewed columns and immutable versions table are not installed. This is a migration/readiness blocker, not an instruction to infer missing values.

## External integration findings

### DMS brand boundary

The DMS-owned verification callbacks `markChecklistSubmitted`, `markChecklistVerified`, and `markChecklistRejected` call checklist mutation methods without an explicit current-brand argument. Recruitment reads and the Recruitment attach/synchronize paths now validate onboarding/current-brand ownership, but changing DMS controller contracts is outside this task. DMS should add an authenticated brand ownership check before any checklist status mutation.

### Employee Master concurrency constraints

`hrms_employee_position_assignments` does not have a database constraint that conditionally guarantees one active occupant per seat. Application locking/validation is used, but a database-enforced active-seat uniqueness design remains owned by Employee Master.

`hrms_users` enforces `(brand_id, external_user_id)` uniqueness, while Factor identity is not globally unique. The Employee Master handoff performs cross-brand Factor/ERP checks, but a final schema-level policy for global Factor identity reuse remains an Employee Master decision.

No Employee Master schema or workflow was changed for these findings.

### ERP/Factor transaction boundary

The authoritative ERP identity source uses a separate database connection. Its verification/update cannot participate atomically in the HRMS MySQL transaction that creates the employee and occupies a seat. The implementation pre-validates identity, fails closed, and leaves Recruitment retryable, but true distributed atomicity would require an owning-system idempotent API/outbox contract.

### Asset Management

Recruitment tracks onboarding handover requirements and evidence only. It does not create inventory records or claim that a device/access grant exists. Asset ownership and provisioning status remain external. No Asset Management source was changed.

### Email infrastructure

No safe mail recipient or sandbox was configured. Delivery code records truthful success/failure and supports permissioned retry, but live SMTP acceptance was not performed. SMTP configuration was not changed.

### Authentication/browser

The in-app browser session was unauthenticated and redirected to sign-in. Authenticated UI screenshots, responsive acceptance, theme switching, network inspection, and console checks remain pending. Shared authentication was not changed.

## Runtime and tooling limitations

- Exact PHP 7.4.33 runtime unavailable; CLI is PHP 8.2.31.
- No root `spark` executable; dynamic route listing was not available.
- No Git repository at workspace root; focused timestamped backup used instead.
- Governed schema not installed; write-path fixture E2E remains gated.
- MySQL DDL can implicitly commit. The rollback script is deliberately blocked to prevent automatic loss of immutable lineage.

## Migration decision gates

Before applying `02-apply.sql`:

1. Review all `01-precheck.sql` result sets.
2. Resolve or formally accept the 5 + 2 historical exceptions without guessed mappings.
3. Confirm Employee Master position/seat authority and vacancy records for new offers.
4. Confirm DMS ownership checks or consciously accept the external integration risk.
5. Prepare a database backup and maintenance window.
6. Configure disposable Factor identities and a mail sandbox for post-migration tests.

After applying the schema, run `03-verify.sql` and the governed disposable E2E before enabling production conversion.

