<?php

/**
 * Pure authorization rules. No database connection and no production dependency.
 * PHP 7.4 compatible.
 */

require dirname(__DIR__, 2) . '/API/V1/Tracking/_bootstrap.php';

function tracking_auth_assert($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, "FAIL " . $message . PHP_EOL);
        exit(1);
    }
    echo "PASS " . $message . PHP_EOL;
}

$actor = array(
    'factor_user_id' => 10,
    'main_user_id' => 10,
    'erp_user_id' => 10,
    'hrms_user_id' => 0,
    'brand_id' => 'BR100',
);
$session = array(
    'source_module' => 'hrms',
    'brand_id' => 'BR100',
    'branch_id' => 'BH1',
    'factor_user_id' => 99,
    'erp_user_id' => 99,
    'main_user_id' => 99,
    'hrms_user_id' => 10,
    'reference_type' => 'hrms_field_assignment',
    'reference_id' => '5',
);

tracking_auth_assert(!tracking_actor_owns_session($actor, $session), 'Factor id 10 does not own an HRMS employee 10 session');
tracking_auth_assert(!tracking_actor_can_write_session($actor, $session), 'Write follows the same identity split');

$actor['hrms_user_id'] = 10;
$actor['factor_user_id'] = 0;
$actor['main_user_id'] = 0;
$actor['erp_user_id'] = 0;
// Ownership is Factor-first: an HRMS employee id alone never owns a session.
tracking_auth_assert(!tracking_actor_owns_session($actor, $session), 'An HRMS employee id alone never owns a session');

$actor['factor_user_id'] = 99;
$actor['hrms_user_id'] = 0;
$actor['brand_id'] = 'BR200';
tracking_auth_assert(!tracking_actor_can_write_session($actor, $session), 'Same Factor user is refused across brands');
$actor['brand_id'] = 'br100';
tracking_auth_assert(tracking_actor_can_write_session($actor, $session), 'Brand comparison ignores letter case');

$grant = array(
    'holder_factor_user_id' => 10,
    'holder_hrms_user_id' => 77,
    'brand_id' => 'BR100',
);
$actor = array('factor_user_id' => 77, 'main_user_id' => 77, 'erp_user_id' => 77, 'hrms_user_id' => 0, 'brand_id' => 'BR100');
tracking_auth_assert(!tracking_grant_held_by_actor($actor, $grant), 'A Factor id cannot present an HRMS holder id');
$actor['factor_user_id'] = 10;
tracking_auth_assert(tracking_grant_held_by_actor($actor, $grant), 'The Factor holder matches the Factor column');
$actor['brand_id'] = 'BR9';
tracking_auth_assert(!tracking_grant_brand_fits_actor($actor, $grant), 'A grant from another brand is refused');

// Branch handling. The CI session branch is rewritten by every HRMS request.
$actor = array('factor_user_id' => 10, 'main_user_id' => 10, 'erp_user_id' => 10, 'hrms_user_id' => 0, 'brand_id' => 'BR100', 'branch_id' => 'BH-OTHER');
$grant = array('holder_factor_user_id' => 10, 'brand_id' => 'BR100', 'branch_id' => 'BH1');
tracking_auth_assert(tracking_grant_brand_fits_actor($actor, $grant, false), 'A start grant carries its own branch; session branch drift does not refuse it');
tracking_auth_assert(!tracking_grant_brand_fits_actor($actor, $grant, true), 'A delegated grant still requires the actor branch to match');
$actor['brand_id'] = 'BR9';
tracking_auth_assert(!tracking_grant_brand_fits_actor($actor, $grant, false), 'A start grant never crosses brands');
$ownSession = array('brand_id' => 'BR100', 'branch_id' => 'BH1', 'factor_user_id' => 10);
$actor = array('factor_user_id' => 10, 'brand_id' => 'BR100', 'branch_id' => 'BH-OTHER');
tracking_auth_assert(tracking_actor_can_write_session($actor, $ownSession), 'The session owner keeps access when the selected branch changes');
$actor['factor_user_id'] = 11;
tracking_auth_assert(!tracking_actor_can_write_session($actor, $ownSession), 'Another employee in the same brand cannot write the session');

$legacy = array('subject_ids' => json_encode(array(10, 77)));
$parsed = tracking_grant_subject_ids($legacy);
tracking_auth_assert($parsed['factor'] === array(10, 77) && $parsed['hrms'] === array(), 'A legacy subject list stays in the Factor domain');

$typed = array('subject_ids' => json_encode(array('factor' => array(99), 'hrms' => array(10))));
$matchGrant = array(
    'source_module' => 'hrms',
    'brand_id' => 'BR100',
    'branch_id' => 'BH1', // an empty branch is never a wildcard
    'reference_type' => 'hrms_field_assignment',
    'reference_id' => '',
    'scope' => 'subjects',
    'subject_ids' => $typed['subject_ids'],
);
$session['factor_user_id'] = 10;
$session['erp_user_id'] = 10;
$session['main_user_id'] = 10;
$session['hrms_user_id'] = 55;
tracking_auth_assert(!tracking_session_matches_grant($session, $matchGrant), 'An HRMS subject does not open a different Factor id on the same number');
$session['factor_user_id'] = 99;
$session['hrms_user_id'] = 10;
tracking_auth_assert(tracking_session_matches_grant($session, $matchGrant), 'The Factor subject and the HRMS subject both match their own columns');

$salesGrant = $matchGrant;
$salesGrant['source_module'] = 'sales';
$salesGrant['scope'] = 'brand';
tracking_auth_assert(!tracking_session_matches_grant($session, $salesGrant), 'A Sales brand grant cannot read an HRMS session');

echo "ALL PASS" . PHP_EOL;
