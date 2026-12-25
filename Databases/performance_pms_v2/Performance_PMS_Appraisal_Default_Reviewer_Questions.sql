-- =============================================================================
-- Standard Appraisal Framework — default Peer / HOD / Manager questions
-- NON-PRODUCTION until you deliberately enable it.
--
-- Does not insert reviewer assignments, ratings, answers, scores, or employees.
-- Does not delete question rows or historical answers.
-- Does not touch another brand or another framework.
--
-- The mutation runs only when @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1.
-- The framework is resolved by brand + name, never by a hardcoded id.
--
-- The flag below is 0, so sourcing this file does nothing.
-- To apply, change that assignment to 1, source the file, then set it back to 0.
-- =============================================================================

SET NAMES utf8mb4;
SET @PMS_REVIEWER_QUESTION_SEED_ENABLE := 0;
SET @PMS_REVIEWER_QUESTION_BRAND_ID := 1;

SET @PMS_REVIEWER_FRAMEWORK_ID := (
    SELECT id
    FROM hrms_performance_frameworks
    WHERE brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID
      AND purpose = 'appraisal'
      AND status = 'active'
      AND name = 'Standard Appraisal Framework'
    ORDER BY is_default DESC, id ASC
    LIMIT 1
);

-- Pre-check. Safe to run while the seed is disabled.
SELECT @PMS_REVIEWER_QUESTION_BRAND_ID AS brand_id,
       @PMS_REVIEWER_FRAMEWORK_ID AS framework_id,
       @PMS_REVIEWER_QUESTION_SEED_ENABLE AS seed_enable;

SELECT component_key, question_type, employee_required, is_active, COUNT(*) AS question_count
FROM hrms_performance_appraisal_questions
WHERE brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID
  AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
GROUP BY component_key, question_type, employee_required, is_active
ORDER BY is_active DESC, component_key, question_type;

START TRANSACTION;

-- Align an existing canonical row. Insert it only when that exact text is absent.
UPDATE hrms_performance_appraisal_questions
SET component_key = 'team_cooperation', section_key = 'team_cooperation', question_type = 'rating',
    employee_required = 0, is_active = 1, sort_order = 1, updated_at = NOW()
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID
  AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
  AND question_text = 'How effectively does this employee collaborate with teammates?';
INSERT INTO hrms_performance_appraisal_questions
    (brand_id, framework_id, component_key, section_key, question_text, question_type, employee_required, sort_order, is_active, created_at, updated_at)
SELECT @PMS_REVIEWER_QUESTION_BRAND_ID, @PMS_REVIEWER_FRAMEWORK_ID, 'team_cooperation', 'team_cooperation',
       'How effectively does this employee collaborate with teammates?', 'rating', 0, 1, 1, NOW(), NOW()
FROM DUAL
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND @PMS_REVIEWER_FRAMEWORK_ID IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM hrms_performance_appraisal_questions
      WHERE brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
        AND question_text = 'How effectively does this employee collaborate with teammates?'
  );

UPDATE hrms_performance_appraisal_questions
SET component_key = 'team_cooperation', section_key = 'team_cooperation', question_type = 'rating',
    employee_required = 0, is_active = 1, sort_order = 2, updated_at = NOW()
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID
  AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
  AND question_text = 'How consistently does this employee communicate, support colleagues and share information?';
INSERT INTO hrms_performance_appraisal_questions
    (brand_id, framework_id, component_key, section_key, question_text, question_type, employee_required, sort_order, is_active, created_at, updated_at)
SELECT @PMS_REVIEWER_QUESTION_BRAND_ID, @PMS_REVIEWER_FRAMEWORK_ID, 'team_cooperation', 'team_cooperation',
       'How consistently does this employee communicate, support colleagues and share information?', 'rating', 0, 2, 1, NOW(), NOW()
FROM DUAL
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND @PMS_REVIEWER_FRAMEWORK_ID IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM hrms_performance_appraisal_questions
      WHERE brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
        AND question_text = 'How consistently does this employee communicate, support colleagues and share information?'
  );

UPDATE hrms_performance_appraisal_questions
SET component_key = 'team_cooperation', section_key = 'team_cooperation', question_type = 'rating',
    employee_required = 0, is_active = 1, sort_order = 3, updated_at = NOW()
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID
  AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
  AND question_text = 'How effectively does this employee handle teamwork, blockers or disagreements?';
INSERT INTO hrms_performance_appraisal_questions
    (brand_id, framework_id, component_key, section_key, question_text, question_type, employee_required, sort_order, is_active, created_at, updated_at)
SELECT @PMS_REVIEWER_QUESTION_BRAND_ID, @PMS_REVIEWER_FRAMEWORK_ID, 'team_cooperation', 'team_cooperation',
       'How effectively does this employee handle teamwork, blockers or disagreements?', 'rating', 0, 3, 1, NOW(), NOW()
FROM DUAL
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND @PMS_REVIEWER_FRAMEWORK_ID IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM hrms_performance_appraisal_questions
      WHERE brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
        AND question_text = 'How effectively does this employee handle teamwork, blockers or disagreements?'
  );

UPDATE hrms_performance_appraisal_questions
SET component_key = 'team_cooperation', section_key = 'team_cooperation', question_type = 'long_text',
    employee_required = 0, is_active = 1, sort_order = 4, updated_at = NOW()
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID
  AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
  AND question_text = 'Share a brief example or comment about this employee''s teamwork and behaviour.';
INSERT INTO hrms_performance_appraisal_questions
    (brand_id, framework_id, component_key, section_key, question_text, question_type, employee_required, sort_order, is_active, created_at, updated_at)
SELECT @PMS_REVIEWER_QUESTION_BRAND_ID, @PMS_REVIEWER_FRAMEWORK_ID, 'team_cooperation', 'team_cooperation',
       'Share a brief example or comment about this employee''s teamwork and behaviour.', 'long_text', 0, 4, 1, NOW(), NOW()
FROM DUAL
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND @PMS_REVIEWER_FRAMEWORK_ID IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM hrms_performance_appraisal_questions
      WHERE brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
        AND question_text = 'Share a brief example or comment about this employee''s teamwork and behaviour.'
  );

UPDATE hrms_performance_appraisal_questions
SET component_key = 'learning', section_key = 'learning', question_type = 'rating',
    employee_required = 0, is_active = 1, sort_order = 5, updated_at = NOW()
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID
  AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
  AND question_text = 'How effectively has this employee developed relevant skills or knowledge during the appraisal period?';
INSERT INTO hrms_performance_appraisal_questions
    (brand_id, framework_id, component_key, section_key, question_text, question_type, employee_required, sort_order, is_active, created_at, updated_at)
SELECT @PMS_REVIEWER_QUESTION_BRAND_ID, @PMS_REVIEWER_FRAMEWORK_ID, 'learning', 'learning',
       'How effectively has this employee developed relevant skills or knowledge during the appraisal period?', 'rating', 0, 5, 1, NOW(), NOW()
FROM DUAL
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND @PMS_REVIEWER_FRAMEWORK_ID IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM hrms_performance_appraisal_questions
      WHERE brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
        AND question_text = 'How effectively has this employee developed relevant skills or knowledge during the appraisal period?'
  );

UPDATE hrms_performance_appraisal_questions
SET component_key = 'learning', section_key = 'learning', question_type = 'rating',
    employee_required = 0, is_active = 1, sort_order = 6, updated_at = NOW()
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID
  AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
  AND question_text = 'How effectively has the employee applied new learning in their role?';
INSERT INTO hrms_performance_appraisal_questions
    (brand_id, framework_id, component_key, section_key, question_text, question_type, employee_required, sort_order, is_active, created_at, updated_at)
SELECT @PMS_REVIEWER_QUESTION_BRAND_ID, @PMS_REVIEWER_FRAMEWORK_ID, 'learning', 'learning',
       'How effectively has the employee applied new learning in their role?', 'rating', 0, 6, 1, NOW(), NOW()
FROM DUAL
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND @PMS_REVIEWER_FRAMEWORK_ID IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM hrms_performance_appraisal_questions
      WHERE brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
        AND question_text = 'How effectively has the employee applied new learning in their role?'
  );

UPDATE hrms_performance_appraisal_questions
SET component_key = 'learning', section_key = 'learning', question_type = 'rating',
    employee_required = 0, is_active = 1, sort_order = 7, updated_at = NOW()
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID
  AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
  AND question_text = 'How ready is the employee for the next level of development in their role?';
INSERT INTO hrms_performance_appraisal_questions
    (brand_id, framework_id, component_key, section_key, question_text, question_type, employee_required, sort_order, is_active, created_at, updated_at)
SELECT @PMS_REVIEWER_QUESTION_BRAND_ID, @PMS_REVIEWER_FRAMEWORK_ID, 'learning', 'learning',
       'How ready is the employee for the next level of development in their role?', 'rating', 0, 7, 1, NOW(), NOW()
FROM DUAL
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND @PMS_REVIEWER_FRAMEWORK_ID IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM hrms_performance_appraisal_questions
      WHERE brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
        AND question_text = 'How ready is the employee for the next level of development in their role?'
  );

UPDATE hrms_performance_appraisal_questions
SET component_key = 'learning', section_key = 'learning', question_type = 'long_text',
    employee_required = 0, is_active = 1, sort_order = 8, updated_at = NOW()
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID
  AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
  AND question_text = 'Recommended learning or development focus for the next period.';
INSERT INTO hrms_performance_appraisal_questions
    (brand_id, framework_id, component_key, section_key, question_text, question_type, employee_required, sort_order, is_active, created_at, updated_at)
SELECT @PMS_REVIEWER_QUESTION_BRAND_ID, @PMS_REVIEWER_FRAMEWORK_ID, 'learning', 'learning',
       'Recommended learning or development focus for the next period.', 'long_text', 0, 8, 1, NOW(), NOW()
FROM DUAL
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND @PMS_REVIEWER_FRAMEWORK_ID IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM hrms_performance_appraisal_questions
      WHERE brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
        AND question_text = 'Recommended learning or development focus for the next period.'
  );

UPDATE hrms_performance_appraisal_questions
SET component_key = 'manager_rating', section_key = 'manager_rating', question_type = 'rating',
    employee_required = 0, is_active = 1, sort_order = 9, updated_at = NOW()
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID
  AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
  AND question_text = 'Overall contribution during the appraisal period.';
INSERT INTO hrms_performance_appraisal_questions
    (brand_id, framework_id, component_key, section_key, question_text, question_type, employee_required, sort_order, is_active, created_at, updated_at)
SELECT @PMS_REVIEWER_QUESTION_BRAND_ID, @PMS_REVIEWER_FRAMEWORK_ID, 'manager_rating', 'manager_rating',
       'Overall contribution during the appraisal period.', 'rating', 0, 9, 1, NOW(), NOW()
FROM DUAL
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND @PMS_REVIEWER_FRAMEWORK_ID IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM hrms_performance_appraisal_questions
      WHERE brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
        AND question_text = 'Overall contribution during the appraisal period.'
  );

UPDATE hrms_performance_appraisal_questions
SET component_key = 'manager_rating', section_key = 'manager_rating', question_type = 'rating',
    employee_required = 0, is_active = 1, sort_order = 10, updated_at = NOW()
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID
  AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
  AND question_text = 'Ownership, consistency and reliability in assigned responsibilities.';
INSERT INTO hrms_performance_appraisal_questions
    (brand_id, framework_id, component_key, section_key, question_text, question_type, employee_required, sort_order, is_active, created_at, updated_at)
SELECT @PMS_REVIEWER_QUESTION_BRAND_ID, @PMS_REVIEWER_FRAMEWORK_ID, 'manager_rating', 'manager_rating',
       'Ownership, consistency and reliability in assigned responsibilities.', 'rating', 0, 10, 1, NOW(), NOW()
FROM DUAL
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND @PMS_REVIEWER_FRAMEWORK_ID IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM hrms_performance_appraisal_questions
      WHERE brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
        AND question_text = 'Ownership, consistency and reliability in assigned responsibilities.'
  );

UPDATE hrms_performance_appraisal_questions
SET component_key = 'manager_rating', section_key = 'manager_rating', question_type = 'rating',
    employee_required = 0, is_active = 1, sort_order = 11, updated_at = NOW()
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID
  AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
  AND question_text = 'Quality and impact of the employee''s work.';
INSERT INTO hrms_performance_appraisal_questions
    (brand_id, framework_id, component_key, section_key, question_text, question_type, employee_required, sort_order, is_active, created_at, updated_at)
SELECT @PMS_REVIEWER_QUESTION_BRAND_ID, @PMS_REVIEWER_FRAMEWORK_ID, 'manager_rating', 'manager_rating',
       'Quality and impact of the employee''s work.', 'rating', 0, 11, 1, NOW(), NOW()
FROM DUAL
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND @PMS_REVIEWER_FRAMEWORK_ID IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM hrms_performance_appraisal_questions
      WHERE brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
        AND question_text = 'Quality and impact of the employee''s work.'
  );

UPDATE hrms_performance_appraisal_questions
SET component_key = 'manager_rating', section_key = 'manager_rating', question_type = 'long_text',
    employee_required = 0, is_active = 1, sort_order = 12, updated_at = NOW()
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID
  AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
  AND question_text = 'Manager summary and justification.';
INSERT INTO hrms_performance_appraisal_questions
    (brand_id, framework_id, component_key, section_key, question_text, question_type, employee_required, sort_order, is_active, created_at, updated_at)
SELECT @PMS_REVIEWER_QUESTION_BRAND_ID, @PMS_REVIEWER_FRAMEWORK_ID, 'manager_rating', 'manager_rating',
       'Manager summary and justification.', 'long_text', 0, 12, 1, NOW(), NOW()
FROM DUAL
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND @PMS_REVIEWER_FRAMEWORK_ID IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM hrms_performance_appraisal_questions
      WHERE brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
        AND question_text = 'Manager summary and justification.'
  );

-- Older default self-reflection prompts stay in the table. They are not the reviewer form.
UPDATE hrms_performance_appraisal_questions
SET is_active = 0, employee_required = 0, updated_at = NOW()
WHERE @PMS_REVIEWER_QUESTION_SEED_ENABLE = 1
  AND brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID
  AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
  AND is_active = 1
  AND question_text IN (
      'Describe how you collaborated with your team during this appraisal period.',
      'Give one example where you supported a colleague or worked across teams.',
      'How did you handle communication, blockers or disagreements within the team?',
      'What new skill, tool or knowledge did you learn during this appraisal period?',
      'How did you apply that learning in your work?',
      'What skill or development area would you like to focus on next?',
      'Collaborates effectively with colleagues and contributes to shared team outcomes.',
      'Supports colleagues and works constructively across the team.',
      'Communicates professionally and handles blockers or disagreements constructively.',
      'Demonstrates measurable growth in role-relevant skills or knowledge.',
      'Applies newly learned skills or knowledge effectively in day-to-day work.',
      'Shows initiative in continued learning and development.'
  );

COMMIT;

-- Post-check.
SELECT component_key, question_type, employee_required, is_active, COUNT(*) AS question_count
FROM hrms_performance_appraisal_questions
WHERE brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID
  AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
GROUP BY component_key, question_type, employee_required, is_active
ORDER BY is_active DESC, component_key, question_type;

SELECT id, component_key, question_type, employee_required, is_active, sort_order, question_text
FROM hrms_performance_appraisal_questions
WHERE brand_id = @PMS_REVIEWER_QUESTION_BRAND_ID
  AND framework_id = @PMS_REVIEWER_FRAMEWORK_ID
  AND is_active = 1
ORDER BY sort_order, id;
