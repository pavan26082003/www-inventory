<?php
/**
 * Deletes Arctic Fox (brand 1) recruitment transactional rows only.
 * Keeps jobs, settings, templates, brand 2, and existing employees.
 * PHP 7.4 compatible.
 */
$mysqli = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db', 3306);
if ($mysqli->connect_errno) {
    fwrite(STDERR, $mysqli->connect_error . PHP_EOL);
    exit(1);
}
$mysqli->set_charset('utf8mb4');

function scalar($mysqli, $sql)
{
    $result = $mysqli->query($sql);
    if (!$result) {
        throw new RuntimeException($mysqli->error . ' :: ' . $sql);
    }
    $row = $result->fetch_row();
    $result->free();
    return $row ? $row[0] : null;
}

$guardSql = array(
    'b2_applications' => "SELECT COUNT(*) FROM hrms_recruitment_applications WHERE brand_id=2",
    'b2_candidates' => "SELECT COUNT(*) FROM hrms_recruitment_candidates WHERE brand_id=2",
    'b2_offers' => "SELECT COUNT(*) FROM hrms_recruitment_offers WHERE brand_id=2",
    'b2_onboarding' => "SELECT COUNT(*) FROM hrms_onboarding_records WHERE brand_id=2",
    'b2_jobs' => "SELECT COUNT(*) FROM hrms_recruitment_jobs WHERE brand_id=2",
    'b1_jobs' => "SELECT COUNT(*) FROM hrms_recruitment_jobs WHERE brand_id=1",
    'user_92' => "SELECT COUNT(*) FROM hrms_users WHERE id=92",
    'user_93' => "SELECT COUNT(*) FROM hrms_users WHERE id=93",
    'settings' => "SELECT COUNT(*) FROM hrms_recruitment_settings WHERE brand_id=1",
);

$before = array();
foreach ($guardSql as $key => $sql) {
    $before[$key] = (string) scalar($mysqli, $sql);
}

$statements = array(
    "DELETE FROM hrms_recruitment_communication_attempts WHERE brand_id=1",
    "DELETE FROM hrms_recruitment_communication_outbox WHERE brand_id=1",
    "DELETE FROM hrms_recruitment_interview_scorecards WHERE brand_id=1",
    "DELETE FROM hrms_recruitment_interview_panelists WHERE brand_id=1",
    "DELETE FROM hrms_recruitment_interviews WHERE brand_id=1",
    "DELETE FROM hrms_recruitment_selection_decisions WHERE brand_id=1",
    "DELETE FROM hrms_recruitment_pre_offer_tokens WHERE brand_id=1",
    "DELETE FROM hrms_recruitment_pre_offer_documents WHERE brand_id=1",
    "DELETE FROM hrms_recruitment_pre_offer_cases WHERE brand_id=1",
    "DELETE FROM hrms_recruitment_offer_versions WHERE brand_id=1",
    "DELETE FROM hrms_recruitment_offers WHERE brand_id=1",
    "DELETE FROM hrms_recruitment_handoffs WHERE brand_id=1",
    "DELETE FROM hrms_recruitment_onboarding_uploads WHERE brand_id=1",
    "DELETE FROM hrms_recruitment_referrals WHERE brand_id=1",
    "DELETE FROM hrms_recruitment_referral_links WHERE brand_id=1",
    "DELETE FROM hrms_onboarding_acknowledgements WHERE brand_id=1",
    "DELETE FROM hrms_onboarding_asset_handovers WHERE brand_id=1",
    "DELETE FROM hrms_onboarding_document_checklist WHERE brand_id=1",
    "DELETE FROM hrms_onboarding_document_versions WHERE brand_id=1",
    "DELETE FROM hrms_onboarding_tasks WHERE brand_id=1",
    "DELETE FROM hrms_onboarding_records WHERE brand_id=1",
    "DELETE FROM hrms_recruitment_applications WHERE brand_id=1",
    "DELETE FROM hrms_recruitment_candidates WHERE brand_id=1",
    "DELETE FROM hrms_talent_activity_timeline WHERE brand_id=1",
    "DELETE FROM hrms_talent_email_logs WHERE brand_id=1",
    "DELETE FROM hrms_talent_job_source_clicks WHERE brand_id=1",
    "DELETE i FROM hrms_public_form_email_invites i INNER JOIN hrms_public_form_links l ON l.id=i.form_link_id WHERE l.brand_id=1 AND l.form_type='candidate_application'",
    "DELETE FROM hrms_public_form_submissions WHERE brand_id=1 AND form_type='candidate_application'",
    "DELETE FROM hrms_public_form_links WHERE brand_id=1 AND form_type='candidate_application'",
    "DELETE FROM hrms_rec_v2_activity_log WHERE brand_id=1",
    "DELETE FROM hrms_rec_v2_application_reviews WHERE brand_id=1",
    "DELETE FROM hrms_rec_v2_application_stage_history WHERE brand_id=1",
    "DELETE FROM hrms_rec_v2_assessments WHERE brand_id=1",
    "DELETE FROM hrms_rec_v2_communication_events WHERE brand_id=1",
    "DELETE FROM hrms_rec_v2_communications WHERE brand_id=1",
    "DELETE FROM hrms_rec_v2_decisions WHERE brand_id=1",
    "DELETE FROM hrms_rec_v2_hiring_exceptions WHERE brand_id=1",
    "DELETE FROM hrms_rec_v2_hiring_requests WHERE brand_id=1",
    "DELETE FROM hrms_rec_v2_interview_panel WHERE brand_id=1",
    "DELETE FROM hrms_rec_v2_interviews WHERE brand_id=1",
    "DELETE FROM hrms_rec_v2_onboarding_identity_links WHERE brand_id=1",
    "DELETE FROM hrms_rec_v2_onboarding_tasks WHERE brand_id=1",
    "DELETE FROM hrms_rec_v2_onboarding_cases WHERE brand_id=1",
    "DELETE FROM hrms_rec_v2_offers WHERE brand_id=1",
    "DELETE FROM hrms_rec_v2_referral_rewards WHERE brand_id=1",
    "DELETE FROM hrms_rec_v2_referrals WHERE brand_id=1",
    "DELETE FROM hrms_rec_v2_referral_links WHERE brand_id=1",
    "DELETE FROM hrms_rec_v2_applications WHERE brand_id=1",
    "DELETE FROM hrms_rec_v2_candidates WHERE brand_id=1",
);

$mysqli->begin_transaction();
try {
    foreach ($statements as $sql) {
        if (!$mysqli->query($sql)) {
            throw new RuntimeException($mysqli->error . ' :: ' . $sql);
        }
        echo 'ok ' . $mysqli->affected_rows . ' :: ' . strtok($sql, ' ') . ' ' . substr($sql, 0, 80) . PHP_EOL;
    }
    foreach ($guardSql as $key => $sql) {
        $after = (string) scalar($mysqli, $sql);
        if ($after !== $before[$key]) {
            throw new RuntimeException($key . ' changed from ' . $before[$key] . ' to ' . $after);
        }
    }
    $left = array(
        'b1_applications' => (int) scalar($mysqli, "SELECT COUNT(*) FROM hrms_recruitment_applications WHERE brand_id=1"),
        'b1_candidates' => (int) scalar($mysqli, "SELECT COUNT(*) FROM hrms_recruitment_candidates WHERE brand_id=1"),
        'b1_offers' => (int) scalar($mysqli, "SELECT COUNT(*) FROM hrms_recruitment_offers WHERE brand_id=1"),
        'b1_onboarding' => (int) scalar($mysqli, "SELECT COUNT(*) FROM hrms_onboarding_records WHERE brand_id=1"),
    );
    foreach ($left as $key => $count) {
        if ($count !== 0) {
            throw new RuntimeException($key . ' still has ' . $count . ' rows');
        }
    }
    $mysqli->commit();
    echo 'COMMIT' . PHP_EOL;
    echo json_encode(array('before' => $before, 'cleared' => $left), JSON_PRETTY_PRINT) . PHP_EOL;
} catch (Throwable $e) {
    $mysqli->rollback();
    fwrite(STDERR, 'ROLLBACK ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
