<?php
/**
 * Static regression checks for the employee-only Travel & Claims rebuild.
 * No database writes; validates ownership/security seams and UI contracts.
 */
$root = dirname(__DIR__, 2);
$view = file_get_contents($root . '/app/Views/Hrms/pages/field-operations-self.php');
$budget = file_get_contents($root . '/app/Models/HRMS/HRMSFieldTravelBudgetModel.php');
$proof = file_get_contents($root . '/API/V1/Tracking/proof.php');
$manager = file_get_contents($root . '/app/Views/Hrms/pages/field-operations-travel-claims.php');
$pass = 0;
$fail = 0;
function checkTravelClaims($condition, $label, &$pass, &$fail)
{
    if ($condition) {
        $pass++;
        echo "PASS {$label}\n";
    } else {
        $fail++;
        echo "FAIL {$label}\n";
    }
}

checkTravelClaims(strpos($view, 'My Travel &amp; Claims') !== false, 'employee travel claims heading', $pass, $fail);
checkTravelClaims(strpos($view, 'Travel Budget') !== false && strpos($view, 'Monthly Claims') !== false, 'separate travel budget and monthly claim tabs', $pass, $fail);
checkTravelClaims(strpos($view, 'Advances received') !== false && strpos($view, 'Eligible distance') !== false && strpos($view, 'Total claim value') !== false, 'real-data KPI labels present', $pass, $fail);
checkTravelClaims(strpos($view, 'My Travel Budget Requests') !== false && strpos($view, 'Budget Request Details') !== false, 'budget list and detail presentation', $pass, $fail);
checkTravelClaims(substr_count($view, 'New Budget Request') === 1, 'one budget-request primary action', $pass, $fail);
checkTravelClaims(strpos($view, 'fo-self-budget-table') !== false && strpos($view, 'table-layout:fixed') !== false && strpos($view, 'min-width:760px') === false, 'desktop budget table has fixed no-scroll layout', $pass, $fail);
checkTravelClaims(strpos($view, 'fo-self-budget-mobile-list') !== false && strpos($view, 'fo-self-budget-drawer') !== false, 'budget switches to cards and drawer below 900px', $pass, $fail);
checkTravelClaims(strpos($view, 'No supporting documents.') !== false && strpos($view, 'current backend') === false && strpos($view, 'filesystem path') === false, 'employee documents language is product-facing', $pass, $fail);
checkTravelClaims(strpos($view, 'Quick Actions') === false, 'redundant quick actions removed', $pass, $fail);
checkTravelClaims(strpos($view, 'claim_month=') !== false && strpos($view, 'monthlyClaimDetail') !== false, 'claim workspace loads month and owned claim detail', $pass, $fail);
checkTravelClaims(strpos($view, 'Fuel / Petrol / Diesel') !== false && strpos($view, 'Hotel / Accommodation') !== false && strpos($view, 'Taxi / Cab') !== false && strpos($view, 'Other / Miscellaneous') !== false, 'expense category choices cover travel use cases', $pass, $fail);
checkTravelClaims(strpos($view, 'expenseProofUpload') !== false && strpos($view, 'monthly_claim_expense') !== false && strpos($view, 'source_proof_id') !== false, 'expense receipt upload uses existing owned proof reference', $pass, $fail);
checkTravelClaims(strpos($view, 'Select a tracked trip before attaching a receipt.') !== false, 'receipt requires a linked tracked trip in UI', $pass, $fail);
checkTravelClaims(strpos($view, 'Submit Monthly Claim') !== false && strpos($view, 'duplicate guard remain authoritative') !== false, 'claim submission confirmation is present', $pass, $fail);
checkTravelClaims(strpos($view, 'fo-self-workbench{height:520px}') !== false && strpos($view, 'fo-self-workbench .fo-self-cards{max-height:100%}') !== false, 'My Field Work desktop panels share fixed height with internal list scroll', $pass, $fail);
checkTravelClaims(strpos($budget, "employee_user_id'] ?? 0) !== \$actorUserId") !== false, 'monthly expense ownership enforced by model', $pass, $fail);
checkTravelClaims(strpos($budget, 'Selected trip does not belong to this claim.') !== false, 'foreign claim trip rejected by model', $pass, $fail);
checkTravelClaims(strpos($budget, 'tracking_proofs WHERE id = ? AND session_id = ?') !== false, 'proof ownership tied to claim trip tracking session', $pass, $fail);
checkTravelClaims(strpos($proof, '$allowedMimes') !== false && strpos($proof, 'Uploaded proof content is not a supported file type.') !== false, 'server verifies detected proof MIME against extension', $pass, $fail);
checkTravelClaims(strpos($manager, 'fo-self-claim-kpis') === false, 'manager travel claims view remains outside employee redesign', $pass, $fail);

echo "RESULT pass={$pass} fail={$fail}\n";
exit($fail ? 1 : 0);
