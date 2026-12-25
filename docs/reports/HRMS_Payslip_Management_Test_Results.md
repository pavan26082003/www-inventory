# HRMS Payslip Management test results

Local only. Host `DESKTOP-RS4BIDG`, database `hrms_db`. Marker `HRMS_PAYSLIP_TEST_20261123`. Script: `writable/tests/hrms_payslip_management_test.php`. Result: **29 passed, 0 failed.**

The signed-in HRMS shell was not exercised. `http://localhost/index.php/hrms/admin/page/payroll` redirects to the E-Factor sign-in page. No credentials were used. The Payslips view was rendered with fixture data in PHP and contains the title, four summary labels, and the three template names.

## What was executed

| Check | Result |
| --- | --- |
| Classic, Modern, and Compact render the same sample net `₹40,200.00`, the same gross, and the same deduction | Pass |
| Employer PF is outside the employee deduction block | Pass |
| Amount in words is present | Pass |
| Draft HTML contains `DRAFT — NOT FOR RELEASE`; the official sample does not | Pass |
| Indian grouping `12,34,567.50` | Pass |
| Calculated fixture run preview is watermarked and writes no `hrms_payslips` row | Pass |
| Official generation on that calculated, unpaid run is rejected | Pass |
| After the fixture is marked paid, one PDF is written from the inserted snapshot (`40,200.00`, Basic `30,000.00`, Employer PF) | Pass. File size 70,995 bytes |
| Template key `classic`, version `1`, and a 64-character SHA-256 are stored | Pass |
| Status after generation is `generated`. The employee route rejects it | Pass |
| A second generate reuses the same row and the same `pdf_path` | Pass |
| Release updates one row. The owning employee can read net 40200. A different employee cannot. Another brand id cannot | Pass |
| After release, a salary-structure gross edit and another generate leave the HTML, path, and `released` status unchanged. The salary value was restored | Pass |
| ZIP of the selected employee contains 1 file. The temp ZIP is deleted | Pass |
| Register counts for that run are 1 employee, 1 generated, 1 released | Pass |
| Payroll run 15 stays `calculated`, payment `pending`, net `1037641.15`, 38 employees | Pass |

The CLI PHP build used for the test does not load `ZipArchive`. The archive was written by the stored-ZIP fallback and then deleted. The PDF itself was produced by the existing `App\Libraries\Pdf` (TCPDF) path.

## Fixture cleanup

Removed after the test:

- Payroll run inserted for January 2099 (id 17) and its item, components, payslip, and audit rows.
- The private PDF resolved from that payslip.
- The empty storage folder `files/users/177/hrms/other/payroll/payslips/2099-01`.
- The temporary salary gross `999999.99` (no row remains at that amount).

Confirmed after cleanup: 0 runs with the marker, 0 items with code `PSLIPTEST`, 0 payslips numbered `PS-209901-%`, 0 preference rows, run 15 unchanged.

## Not executed in a browser

- Clicking This Month, Payslips, and History while signed in.
- Light and dark theme on the new section.
- An employee opening My Payslip from the employee profile screen. The server method used by that screen was called directly and enforced owner plus `released`.
