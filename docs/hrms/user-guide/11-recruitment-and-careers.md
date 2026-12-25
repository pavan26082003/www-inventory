# Recruitment and careers

Recruitment is the hiring desk. Careers is the employee view of open jobs and referrals. They are separate menus.

## Careers (every employee)

**Menu:** Careers  
Any signed-in HRMS user can open it. The page is **Internal Careers**.

You can search by role, department, or location, and switch between **Open Opportunities** and **My Referrals**. **Refresh** reloads the list. **Open Public Careers** appears when the public page is enabled.

Each job shows department, location, employment type, and openings.

- **View Role** opens the public job page.
- **Refer Someone** is enabled only when the referral program is on, you are eligible, and the job has a share link.

The refer dialog copies a link or shares it by Share, WhatsApp, Email, or LinkedIn. You do not type the candidate’s application on this screen. They apply through the link.

The banner shows whether you are eligible, the reward (or “As per policy”), and the attribution window in days. If the program is off, the label is **Program disabled** and Refer Someone stays disabled.

**My Referrals** shows candidate, job, date, and a privacy-safe stage: **Submitted**, **In review / interview**, **Offer stage**, **Hired**, **Closed**. Referral status is Eligible, Not eligible, or Under review. Reward status is Paid, Eligible, Not eligible, Qualification pending, Pending, or As per policy. You do not see interview notes, documents, pay, or the internal evaluation.

## Recruitment (HR and recruiters)

**Menu:** Recruitment  
You need recruitment view or manage rights. HR in the current matrix has the detailed keys (candidates, interviews, offers, onboarding, setup). Admin has recruitment view and manage. Managers, employees, payroll, and viewers do not.

| Screen | What you do |
|---|---|
| Overview | See the hiring desk at a glance. |
| Hiring | Open jobs from approved headcount, and publish sourcing links. |
| Candidates | Move applications from new to joined. |
| Onboarding | Take an accepted offer through joining into Employee Master. |
| Settings | Application form, optional scorecards, and email delivery. |

### Hiring

Two tabs: **Hiring Board** and **Publishing**.

The Hiring Board shows approved Employee Master capacity and open jobs. Origin labels you may see: **Approved Capacity**, **Historical Hiring Request**, **Legacy Exception Job**.

With capacity permission, **Open Job** / **Create Job Opening** starts a job. Job statuses on the board are **open** and **paused**.

**Publishing** copies or opens tracked sourcing links for a job.

The older Hiring Requests list (Draft, Submitted, Awaiting Approval, Approved, Job Open, Rejected, Cancelled) is not a tab on this page. A hiring request raised under Requests still creates a recruitment record. The live board is the approved headcount and the jobs you open from it. Keep designation **Approved Headcount** current or there is nothing to open.

### Candidates

Queues: **Pipeline**, **Application Inbox**, **Talent Pool**.

The drawer describes the path: Review → Shortlist → Interview → Decision → Pre-Offer → Offer → Joining.

Application labels:

| Label | Where they are |
|---|---|
| New | Applied |
| Under Review | Screening or assessment |
| Shortlisted | Ready to interview |
| Interview | Interview scheduled |
| Interview Complete | Interviews done |
| Decision Pending | Final review |
| On Hold | Paused |
| Selected | Chosen, offer not sent yet |
| Offer Sent | Letter is out |
| Offer Accepted | They accepted |
| Joining | Onboarding started |
| Joined | Hired. Employee Master is now the authority. |
| Rejected | Closed without hire |
| Withdrawn | The candidate left the process |

Stage keys underneath are New, Review, Interview, Decision, Offer, and Joining, plus hired and closed. You do not drag someone freely into Offer or Joining. Those are workflow buttons.

After **Selected**:

1. Issue the LOI if your process uses one.
2. Collect candidate documents and complete HR verification.
3. **Send Offer**. The letter moves from draft to sent.
4. The candidate accepts or declines on the secure link. An email reply is not recorded as the decision.
5. HR can **Record Response**, **Resend Offer Letter**, or **Send Offer** again when that is allowed.
6. **Offer accepted** → **Start Joining** / **Start Onboarding**.

Who can shortlist, schedule, select, hold, reject, send an offer, or start onboarding depends on the recruitment permissions (`can_manage_applications`, `can_manage_offers`, `can_send_offers`, `can_start_onboarding`). The candidate’s only action inside HRMS is the offer link.

### Onboarding

“Accepted candidates moving through joining readiness and Employee Master handoff.”

Onboarding starts only from an accepted offer. The onboarding record becomes in progress and the application moves to onboarding. When the person is hired, the profile says Employee Master is now the authority. From that moment, department, salary, and attendance are maintained on the employee record, not on the candidate.

### Settings

Tabs: **Application Form**, **Optional Scorecards**, **Email Delivery**.

Scorecards are optional. HR can finish an interview without one. Letter studio, acknowledgement templates, and message-template editing are not part of this settings page.

## A hire from empty seat to employee

1. HR sets **Approved Headcount** on the designation (Employees → Designations).
2. HR opens a job from that capacity on the Hiring Board and publishes the link.
3. Candidates apply. HR reviews, shortlists, and interviews.
4. HR marks **Selected**, sends the offer, and records the acceptance.
5. HR starts onboarding and finishes joining checks.
6. The person becomes an employee. HR confirms department, designation, manager, and Office / On-site attendance, then links Factor identity if they should sign in.
7. Employee Setup (documents, bank, statutory, salary) is done before the first payroll month that includes them.

## What employees should not do

Do not open Recruitment to refer a friend. Use Careers. Do not expect to see why a referral was rejected beyond the safe stage names.
