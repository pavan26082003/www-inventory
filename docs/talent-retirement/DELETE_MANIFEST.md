# Talent Retirement Delete Manifest

Git cannot restore files in this workspace because `.git` metadata is absent. Every entry below is recoverable from `writable/backup/talent-retirement-cutover-20260728-105522/` or its ZIP (`BFB33BECF1E99063BCB972C1418130B6254540427F2F78FF0AEF07D9EDCFE162`).

Evidence key:

- **A** — `run_talent_retirement_audit.php`: obsolete path absent and canonical owners present.
- **R** — route target validation and repository search: no active route/reference requires the old owner.
- **W** — disposable Recruitment/Exit workflow tests passed.
- **J** — active inline JavaScript syntax and no Talent mutation call passed.

| Deleted project-relative path | Why obsolete | Canonical replacement | Evidence | Compatibility effect |
|---|---|---|---|---|
| `API/V1/HRMS/HRMSPublicTalentApiController.php` | Public Recruitment logic had a Talent owner | `RecruitmentPublicApiController` | A, R, W | Historical public URLs target Recruitment directly |
| `API/V1/HRMS/HRMSTalentApiController.php` | Mixed Recruitment/Exit business controller | Recruitment controllers and `ExitManagementApiController` | A, R, W | Browser URLs redirect; admin mutation API removed |
| `app/Config/HRMSTalentEmail.php` | Talent-named Recruitment mail configuration | `HRMSRecruitmentEmail.php` | R, W | No public contract change |
| `app/Models/HRMS/HRMSPublicTalentModel.php` | Public application data belonged to Recruitment | Recruitment public/form/sourcing models | A, R, W | Historical records/table names preserved |
| `app/Models/HRMS/HRMSTalentModel.php` | Mixed Recruitment/Exit data owner | Canonical Recruitment models and `ExitManagementModel` | A, R, W | No active owner remains; historical rows preserved |
| `app/Models/HRMS/Recruitment/TalentPoolModel.php` | Obsolete product terminology/permission owner | `CandidatePoolModel.php` | R, W | Historical column names retained internally |
| `app/Services/HRMS/Recruitment/TalentPoolService.php` | Obsolete service name | `CandidatePoolService.php` | R, W | Old input field accepted only as data fallback |
| `app/Views/Hrms/pages/recruitment/candidates/candidates.php` | Inactive duplicate candidate view | `recruitment/candidate-pipeline.php` | A, R, J | None; no active route targeted it |
| `app/Views/Hrms/pages/recruitment/setup/public-forms.php` | Inactive duplicate setup view | `recruitment/setup.php` | A, R, J | None; active setup tabs preserved |
| `app/Views/Hrms/pages/recruitment/sourcing.php` | Inactive duplicate sourcing view | `recruitment/hiring/sourcing.php` | A, R, J | None; canonical sourcing tab preserved |
| `app/Views/Hrms/pages/onboarding.php` | Inactive top-level onboarding duplicate | `recruitment/onboarding.php` | A, R, J, W | Canonical Recruitment hash/route used |
| `app/Views/Hrms/pages/talent/overview.php` | Talent module landing page | `recruitment/dashboard.php` | A, R, J | 302/hash redirect to Recruitment dashboard |
| `app/Views/Hrms/pages/talent/hiring-requests.php` | Talent wrapper duplicated Recruitment | `recruitment/hiring/hiring-requests.php` | A, R, J, W | Redirect to Recruitment Hiring & Jobs requests tab |
| `app/Views/Hrms/pages/talent/job-openings.php` | Talent wrapper duplicated Recruitment | `recruitment/hiring/job-openings.php` | A, R, J, W | Redirect to Recruitment Hiring & Jobs jobs tab |
| `app/Views/Hrms/pages/talent/candidates.php` | Talent wrapper duplicated candidate pipeline | `recruitment/candidate-pipeline.php` | A, R, J, W | Redirect to Candidate Pipeline |
| `app/Views/Hrms/pages/talent/interviews.php` | Talent wrapper duplicated Selection | `recruitment/selection/interviews.php` | A, R, J, W | Redirect to Selection & Offers interviews tab |
| `app/Views/Hrms/pages/talent/offers.php` | Talent wrapper duplicated Selection | `recruitment/selection/offers.php` | A, R, J, W | Redirect to Selection & Offers offers tab |
| `app/Views/Hrms/pages/talent/onboarding.php` | Talent-owned onboarding page | `recruitment/onboarding.php` | A, R, J, W | Redirect to Recruitment onboarding |
| `app/Views/Hrms/pages/talent/exit-management.php` | Talent-owned Exit page | `exit/dashboard.php` | A, R, J, W | Redirect to Exit dashboard |
| `app/Views/Hrms/pages/talent/employee-sync.php` | Talent could not own employee creation | Employee Master list/handoff | A, R, W | Redirect to Employee Directory; no legacy write API |
| `app/Views/Hrms/pages/talent/public-form.php` | Duplicate internal public-form wrapper | Recruitment Setup/public form services | A, R, J | Old public links remain controller aliases |
| `app/Views/Hrms/pages/talent/public-forms.php` | Duplicate internal forms workspace | `recruitment/setup.php` | A, R, J | Redirect to Recruitment Setup forms tab |
| `app/Views/Hrms/public/talent-career-job.php` | Talent-named public careers wrapper | Canonical Recruitment careers/public view/controller | A, R, J | Public Recruitment routes preserved |
| `app/Views/Hrms/public/talent-public-form.php` | Talent-named public application wrapper | `recruitment-public-form.php` | A, R, J, W | Historical form URLs delegate to Recruitment |

## Deletion acceptance

- 24 obsolete/superseded files are deleted: 21 runtime/wrapper duplicates covered by the focused absence test plus three rename replacements (`HRMSTalentEmail`, `TalentPoolModel`, `TalentPoolService`).
- Repository route search finds no active dependency on the removed controller/model/view owners.
- No visible Talent navigation entry remains.
- No Talent admin mutation route remains.
- No historical database table or business record was deleted.
