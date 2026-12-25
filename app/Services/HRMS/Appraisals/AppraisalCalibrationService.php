<?php

namespace App\Services\HRMS\Appraisals;

use App\Models\HRMS\Appraisals\AppraisalCalibrationModel;

/**
 * HR calibration use-case service.
 * Owns save/finalize and auditable score-adjustment proposal orchestration.
 * PHP 7.4 compatible.
 */
class AppraisalCalibrationService extends AppraisalCalibrationModel
{
    public function saveCalibrationDraft($brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
    {
        return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $payload, $viewerContext, $meta) {
            return $this->persistCalibration($brandId, $viewerUserId, $payload, false, $viewerContext, $meta);
        });
    }

    public function finalizeCalibration($brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
    {
        return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $payload, $viewerContext, $meta) {
            return $this->persistCalibration($brandId, $viewerUserId, $payload, true, $viewerContext, $meta);
        });
    }

    private function persistCalibration($brandId, int $viewerUserId, array $payload, bool $finalize, array $viewerContext = [], array $meta = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        if (!$this->canManageCalibrationFromContext($viewerContext)) {
            throw new \RuntimeException('You do not have permission to manage HR calibration.');
        }
        if (empty($this->calibrationSchemaStatus()['schema_ready'])) {
            throw new \RuntimeException('HR calibration tables are not installed yet.');
        }

        $calibrationId = (int) ($payload['calibration_id'] ?? ($payload['id'] ?? 0));
        if ($calibrationId <= 0) {
            throw new \RuntimeException('Select a calibration row first.');
        }

        $detail = $this->getCalibrationDetail($brandId, $calibrationId);
        if (empty($detail)) {
            throw new \RuntimeException('Calibration row was not found.');
        }
        if (in_array((string) ($detail['assignment_status'] ?? ''), array('published','archived','cancelled'), true)) {
            throw new \RuntimeException('This appraisal result is already published or closed.');
        }

        $assignmentId = (int) ($detail['assignment_id'] ?? 0);
        $this->assertApprovalStepsTableReady('HR calibration');
        if ($this->departmentApprovalBlocksCalibration($brandId, $assignmentId)) {
            throw new \RuntimeException('Department / Functional Head approval is pending. Complete Approval Desk handoff before HR calibration.');
        }

        $settings = $this->getWorkflowSettings($brandId);
        $scale = is_array($detail['rating_scale'] ?? null)
            ? $detail['rating_scale']
            : $this->effectiveRatingScaleForCycle($brandId, (int) ($detail['cycle_id'] ?? 0));
        $this->assertValidRatingScale($scale, 'HR calibration');
        $scaleMax = (int) ($scale['max'] ?? 0);
        $rating = $this->decimalBetween($payload['hr_final_rating'] ?? ($payload['final_rating'] ?? 0), 0, (float) $scaleMax);
        if ($finalize && $rating <= 0) {
            throw new \RuntimeException('Enter HR final rating before finalizing.');
        }

        // Official score is always the configured weighted formula. HR rating is a formula component.
        // Manual override of the computed score requires appraisals.results.override_score + reason.
        $attendancePreview = $this->attendanceEvidenceForAssignment($brandId, $assignmentId);
        $weightedBuild = $this->buildWeightedScoreBreakdown($settings, array(
            'self_review' => isset($detail['self_rating']) && $detail['self_rating'] !== null ? $this->ratingToPercent((float) $detail['self_rating'], $scaleMax) : 0.0,
            'manager_review' => isset($detail['manager_rating']) && $detail['manager_rating'] !== null ? $this->ratingToPercent((float) $detail['manager_rating'], $scaleMax) : 0.0,
            'attendance' => !empty($attendancePreview['has_data']) ? (float) ($attendancePreview['attendance_evidence_score'] ?? 0) : null,
            'hr_calibration' => $this->ratingToPercent($rating, $scaleMax),
        ), !empty($attendancePreview['has_data']));
        $weightedScore = (float) ($weightedBuild['weighted_score'] ?? 0);
        $score = $weightedScore;
        $overrideApplied = false;
        $adjustmentApplied = false;
        $activeAdjustment = $finalize ? $this->activeCalibrationAdjustment($brandId, $calibrationId) : null;
        $overrideReason = $this->cleanString($payload['override_reason'] ?? ($payload['score_override_reason'] ?? ''), 1500);
        $requestedOverride = array_key_exists('override_final_score', $payload)
            ? $payload['override_final_score']
            : ($payload['final_score_override'] ?? null);
        if ($finalize && ($requestedOverride === null || $requestedOverride === '') && !empty($activeAdjustment)) {
            $proposalBase = (float) ($activeAdjustment['weighted_score'] ?? $weightedScore);
            if (abs($proposalBase - $weightedScore) > 0.05) {
                throw new \RuntimeException('The weighted score changed after the adjustment was proposed. Review the latest evidence and create a new adjustment proposal.');
            }
            $score = $this->decimalBetween($activeAdjustment['proposed_score'] ?? $weightedScore, 0, 100);
            $adjustmentApplied = true;
            $overrideReason = (string) ($activeAdjustment['reason'] ?? '');
        }
        if ($finalize && $requestedOverride !== null && $requestedOverride !== '') {
            $permissions = is_array($viewerContext['permissions'] ?? null) ? $viewerContext['permissions'] : array();
            if (!in_array('appraisals.results.override_score', $permissions, true) && !in_array('*', $permissions, true)) {
                throw new \RuntimeException('Manual score override requires appraisals.results.override_score.');
            }
            if (strlen($overrideReason) < 8) {
                throw new \RuntimeException('A score override reason with at least 8 characters is required.');
            }
            $score = $this->decimalBetween($requestedOverride, 0, 100);
            $overrideApplied = true;
        }

        $gradeRow = $this->gradeForScore($score, $settings['grade_mapping'] ?? array());
        $finalGrade = $this->cleanString($payload['final_grade'] ?? ($gradeRow['grade'] ?? ''), 40);
        if ($finalGrade === '') { $finalGrade = (string) ($gradeRow['grade'] ?? ''); }

        $promotion = $this->cleanString($payload['promotion_recommendation'] ?? 'none', 30);
        if (!in_array($promotion, array('none','recommended','defer'), true)) { $promotion = 'none'; }
        $pip = $this->cleanString($payload['pip_recommendation'] ?? 'none', 30);
        if (!in_array($pip, array('none','recommended'), true)) { $pip = 'none'; }

        // Ticket 1.3: structured appraisal recommendations.
        // Existing calibration table only stores promotion/PIP, so the richer action set is
        // stored in hrms_appraisal_recommendations.recommendation_payload.
        $salaryIncrement = $this->cleanString($payload['salary_increment_recommendation'] ?? 'none', 30);
        if (!in_array($salaryIncrement, array('none','recommended','defer'), true)) { $salaryIncrement = 'none'; }
        $salaryIncrementPercent = $this->cleanString($payload['salary_increment_percent'] ?? '', 40);
        $salaryIncrementAmount = $this->cleanString($payload['salary_increment_amount'] ?? '', 80);
        $newDesignationId = (int) ($payload['new_designation_id'] ?? ($payload['proposed_designation_id'] ?? 0));
        if ($finalize && $promotion === 'recommended' && $newDesignationId <= 0) {
            throw new \RuntimeException('Select a proposed designation before recommending promotion.');
        }
        $confirmation = $this->cleanString($payload['confirmation_recommendation'] ?? 'none', 30);
        if (!in_array($confirmation, array('none','recommended','defer'), true)) { $confirmation = 'none'; }
        $transfer = $this->cleanString($payload['transfer_recommendation'] ?? 'none', 30);
        if (!in_array($transfer, array('none','recommended','defer'), true)) { $transfer = 'none'; }
        $transferDepartment = $this->cleanString($payload['transfer_department'] ?? '', 160);
        $training = $this->cleanString($payload['training_recommendation'] ?? 'none', 30);
        if (!in_array($training, array('none','recommended','defer'), true)) { $training = 'none'; }
        $trainingArea = $this->cleanString($payload['training_area'] ?? '', 180);
        $recommendationNote = $this->cleanString($payload['recommendation_note'] ?? '', 1500);
        $recommendationEffectiveDate = $this->cleanString($payload['recommendation_effective_date'] ?? '', 20);

        $note = $this->cleanString($payload['calibration_note'] ?? '', 3000);
        if ($finalize && strlen(trim($note)) < 10) {
            throw new \RuntimeException('Enter a meaningful HR calibration note before finalizing. Minimum 10 characters are required.');
        }
        $finalRules = is_array($settings['visibility_rules']['final_score_rules'] ?? null) ? $settings['visibility_rules']['final_score_rules'] : array();
        $managerRatingForGap = isset($detail['manager_rating']) && $detail['manager_rating'] !== null ? (float) $detail['manager_rating'] : null;
        if ($finalize && !empty($finalRules['require_hr_change_reason']) && $managerRatingForGap !== null && abs($rating - $managerRatingForGap) >= 0.01 && strlen(trim($note)) < 10) {
            throw new \RuntimeException('Enter HR calibration note/reason when changing the manager rating. Minimum 10 characters are required.');
        }
        $status = $finalize ? 'finalized' : 'calibrated';
        $now = date('Y-m-d H:i:s');

        $update = array(
            'hr_final_rating' => $rating > 0 ? $rating : null,
            'final_grade' => $finalGrade !== '' ? $finalGrade : null,
            'calibration_note' => $note !== '' ? $note : null,
            'promotion_recommendation' => $promotion,
            'pip_recommendation' => $pip,
            'calibrated_by_user_id' => $viewerUserId > 0 ? $viewerUserId : null,
            'calibrated_at' => $now,
            'status' => $status,
            'updated_at' => $now,
        );
        $this->dbUpdateRow($this->tables['calibrations'], $update, array('brand_id' => $brandId, 'id' => $calibrationId));

        $assignmentId = (int) ($detail['assignment_id'] ?? 0);
        if ($assignmentId > 0) {
            $this->dbUpdateRow($this->tables['assignments'], array(
                'status' => $finalize ? 'finalized' : 'hr_calibration',
                'finalized_at' => $finalize ? $now : null,
                'updated_at' => $now,
            ), array('brand_id' => $brandId, 'id' => $assignmentId));
        }

        if ($finalize) {
            $this->upsertFinalResultFromCalibration($brandId, $calibrationId, $viewerUserId, $score, $finalGrade, $note, array(
                'weighted_score' => $weightedScore,
                'weighted_breakdown' => $weightedBuild,
                'override_applied' => $overrideApplied,
                'override_reason' => $overrideReason,
                'override_by_user_id' => $overrideApplied ? $viewerUserId : 0,
                'override_at' => $overrideApplied ? $now : '',
                'adjustment_applied' => $adjustmentApplied,
                'adjustment_id' => $adjustmentApplied ? (int) ($activeAdjustment['id'] ?? 0) : 0,
                'adjustment_reason' => $adjustmentApplied ? (string) ($activeAdjustment['reason'] ?? '') : '',
                'adjustment_by_user_id' => $adjustmentApplied ? (int) ($activeAdjustment['proposed_by_user_id'] ?? 0) : 0,
            ));
            $this->ensureManagementApprovalStep($brandId, (int) ($detail['cycle_id'] ?? 0), $assignmentId, (int) ($detail['employee_user_id'] ?? 0), $viewerUserId);
            $this->syncCalibrationRecommendations($brandId, (int) ($detail['cycle_id'] ?? 0), $assignmentId, (int) ($detail['employee_user_id'] ?? 0), $promotion, $pip, array(
                'hr_final_rating' => $rating,
                'final_score' => $score,
                'weighted_score' => $weightedScore,
                'final_grade' => $finalGrade,
                'calibration_note' => $note,
                'score_override_applied' => $overrideApplied ? 1 : 0,
                'salary_increment_recommendation' => $salaryIncrement,
                'salary_increment_percent' => $salaryIncrementPercent,
                'salary_increment_amount' => $salaryIncrementAmount,
                'new_designation_id' => $newDesignationId > 0 ? $newDesignationId : null,
                'confirmation_recommendation' => $confirmation,
                'transfer_recommendation' => $transfer,
                'transfer_department' => $transferDepartment,
                'training_recommendation' => $training,
                'training_area' => $trainingArea,
                'recommendation_note' => $recommendationNote,
                'recommendation_effective_date' => $recommendationEffectiveDate,
            ), $viewerUserId);
            if ($adjustmentApplied && !empty($activeAdjustment['id']) && $this->hasTable($this->tables['calibration_adjustments'])) {
                $this->dbUpdateRow($this->tables['calibration_adjustments'], array(
                    'status' => 'applied',
                    'applied_by_user_id' => $viewerUserId > 0 ? $viewerUserId : null,
                    'applied_at' => $now,
                    'updated_at' => $now,
                ), array('brand_id' => $brandId, 'id' => (int) $activeAdjustment['id']));
                $this->writeAppraisalAudit($brandId, $viewerUserId, 'appraisal_calibration.adjustment_applied', array(
                    'calibration_id' => $calibrationId,
                    'weighted_score' => $weightedScore,
                ), array(
                    'adjustment_id' => (int) $activeAdjustment['id'],
                    'proposed_score' => $score,
                    'reason' => (string) ($activeAdjustment['reason'] ?? ''),
                ), $meta);
            }
            if ($overrideApplied) {
                $this->writeAppraisalAudit($brandId, $viewerUserId, 'appraisal_result.score_overridden', array(
                    'calibration_id' => $calibrationId,
                    'assignment_id' => $assignmentId,
                    'weighted_score' => $weightedScore,
                ), array(
                    'overridden_score' => $score,
                    'override_reason' => $overrideReason,
                    'actor_user_id' => $viewerUserId,
                    'overridden_at' => $now,
                ), $meta);
            }
        }

        $saved = $this->getCalibrationDetail($brandId, $calibrationId);
        $this->writeAppraisalAudit($brandId, $viewerUserId, $finalize ? 'appraisal_calibration.finalized' : 'appraisal_calibration.saved', $detail, $saved ?: array(), $meta);
        return $saved ?: array();
    }

    private function upsertFinalResultFromCalibration($brandId, int $calibrationId, int $viewerUserId, float $score, string $finalGrade, string $note, array $scoreMeta = []): void
    {
        if (!$this->hasTable($this->tables['final_results'])) { return; }
        $detail = $this->getCalibrationDetail($brandId, $calibrationId);
        if (empty($detail)) { return; }
        $assignmentId = (int) ($detail['assignment_id'] ?? 0);
        if ($assignmentId <= 0) { return; }
        $existing = $this->fetchOne(
            "SELECT id, status FROM {$this->tables['final_results']}
             WHERE brand_id = ? AND assignment_id = ? AND COALESCE(status,'') <> 'superseded'
             ORDER BY id DESC LIMIT 1",
            array($brandId, $assignmentId)
        );
        // Do not recalculate published or locked historical results automatically.
        if (!empty($existing['id']) && in_array(strtolower((string) ($existing['status'] ?? '')), array('published', 'locked'), true)) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $data = array(
            'cycle_id' => (int) ($detail['cycle_id'] ?? 0),
            'assignment_id' => $assignmentId,
            'employee_user_id' => (int) ($detail['employee_user_id'] ?? 0),
            'reviewer_user_id' => !empty($detail['reviewer_user_id']) ? (int) $detail['reviewer_user_id'] : null,
            'final_rating' => (float) ($detail['hr_final_rating'] ?? 0),
            'final_score' => $score,
            'final_grade' => $finalGrade !== '' ? $finalGrade : null,
            'result_summary' => $note !== '' ? $note : null,
            'manager_comments' => (string) ($detail['manager_comments'] ?? ''),
            'hr_comments' => $note !== '' ? $note : null,
            'result_json' => $this->encodeJson($this->buildFinalResultPayload($brandId, $assignmentId, $calibrationId, $detail, $score, $scoreMeta)),
            'status' => 'finalized',
            'updated_at' => $now,
        );
        if (!empty($existing['id'])) {
            $this->dbUpdateRow($this->tables['final_results'], $data, array('brand_id' => $brandId, 'id' => (int) $existing['id']));
            return;
        }
        $data['brand_id'] = $brandId;
        $data['created_at'] = $now;
        $this->dbInsertRow($this->tables['final_results'], $data);
    }

    private function buildFinalResultPayload($brandId, int $assignmentId, int $calibrationId, array $detail, float $finalScore, array $scoreMeta = []): array
    {
        $attendance = $this->attendanceEvidenceForAssignment($brandId, $assignmentId);
        $settings = $this->getWorkflowSettings($brandId);
        $scale = is_array($detail['rating_scale'] ?? null)
            ? $detail['rating_scale']
            : $this->effectiveRatingScaleForCycle($brandId, (int) ($detail['cycle_id'] ?? 0));
        $this->assertValidRatingScale($scale, 'building the final result');
        $scaleMax = (int) ($scale['max'] ?? 0);
        $selfScore = isset($detail['self_rating']) && $detail['self_rating'] !== null ? $this->ratingToPercent((float) $detail['self_rating'], $scaleMax) : 0.0;
        $managerScore = isset($detail['manager_rating']) && $detail['manager_rating'] !== null ? $this->ratingToPercent((float) $detail['manager_rating'], $scaleMax) : 0.0;
        $hrScore = isset($detail['hr_final_rating']) && $detail['hr_final_rating'] !== null
            ? $this->ratingToPercent((float) $detail['hr_final_rating'], $scaleMax)
            : 0.0;
        $scoreBuild = !empty($scoreMeta['weighted_breakdown']) && is_array($scoreMeta['weighted_breakdown'])
            ? $scoreMeta['weighted_breakdown']
            : $this->buildWeightedScoreBreakdown($settings, array(
                'self_review' => $selfScore,
                'manager_review' => $managerScore,
                'attendance' => !empty($attendance['has_data']) ? (float) ($attendance['attendance_evidence_score'] ?? 0) : null,
                'hr_calibration' => $hrScore,
            ), !empty($attendance['has_data']));
        $weightedScore = isset($scoreMeta['weighted_score'])
            ? (float) $scoreMeta['weighted_score']
            : (float) ($scoreBuild['weighted_score'] ?? 0);
        $payload = array(
            'calibration_id' => $calibrationId,
            'manager_rating' => $detail['manager_rating'] ?? null,
            'self_rating' => $detail['self_rating'] ?? null,
            'hr_final_rating' => $detail['hr_final_rating'] ?? null,
            'attendance_evidence' => $attendance,
            'attendance_excluded' => !empty($scoreBuild['attendance_excluded']),
            'attendance_exclusion_reason' => (string) ($scoreBuild['attendance_exclusion_reason'] ?? ''),
            'evidence_count' => $this->evidenceCountForAssignment($brandId, $assignmentId),
            'score_breakdown' => $scoreBuild['breakdown'] ?? array(),
            'weighted_score' => $weightedScore,
            'final_score' => round(min(100, max(0, (float) $finalScore)), 2),
            'final_score_source' => !empty($scoreMeta['adjustment_applied'])
                ? 'calibration_adjustment'
                : (!empty($scoreMeta['override_applied']) ? 'manual_override' : 'weighted_formula'),
        );
        if (!empty($scoreMeta['adjustment_applied'])) {
            $payload['calibration_adjustment'] = array(
                'adjustment_id' => (int) ($scoreMeta['adjustment_id'] ?? 0),
                'original_weighted_score' => $weightedScore,
                'adjusted_score' => round(min(100, max(0, (float) $finalScore)), 2),
                'reason' => (string) ($scoreMeta['adjustment_reason'] ?? ''),
                'proposed_by_user_id' => (int) ($scoreMeta['adjustment_by_user_id'] ?? 0),
            );
        }
        if (!empty($scoreMeta['override_applied'])) {
            $payload['score_override'] = array(
                'original_weighted_score' => $weightedScore,
                'overridden_score' => round(min(100, max(0, (float) $finalScore)), 2),
                'reason' => (string) ($scoreMeta['override_reason'] ?? ''),
                'actor_user_id' => (int) ($scoreMeta['override_by_user_id'] ?? 0),
                'overridden_at' => (string) ($scoreMeta['override_at'] ?? ''),
            );
        }
        return $payload;
    }

/**
 * Create an auditable proposed adjustment to the configured weighted score.
 * The proposal does not overwrite the formula; it is applied only when HR
 * finalizes calibration and the weighted score has not changed since proposal.
 */
public function proposeCalibrationAdjustment($brandId, int $viewerUserId, array $payload, array $viewerContext = array(), array $meta = array()): array
{
    return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $payload, $viewerContext, $meta) {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        if (!$this->canManageCalibrationFromContext($viewerContext)) {
            throw new \RuntimeException('You do not have permission to propose calibration adjustments.');
        }
        if (!$this->hasTable($this->tables['calibration_adjustments'])) {
            throw new \RuntimeException('Calibration adjustment history table is not installed.');
        }
        $calibrationId = (int) ($payload['calibration_id'] ?? ($payload['id'] ?? 0));
        if ($calibrationId <= 0) {
            throw new \RuntimeException('Select a calibration record first.');
        }
        $detail = $this->getCalibrationDetail($brandId, $calibrationId);
        if (empty($detail)) {
            throw new \RuntimeException('Calibration record was not found.');
        }
        if (strtolower((string) ($detail['status'] ?? 'pending')) === 'finalized'
            || in_array(strtolower((string) ($detail['assignment_status'] ?? '')), array('finalized','published','archived','cancelled'), true)) {
            throw new \RuntimeException('This calibration is already finalized or closed. Reopen the appraisal through the approved workflow before adjusting it.');
        }
        $preview = is_array($detail['score_preview'] ?? null) ? $detail['score_preview'] : array();
        $weightedScore = isset($preview['weighted_score'])
            ? (float) $preview['weighted_score']
            : (float) ($detail['weighted_score'] ?? $detail['calculated_score'] ?? 0);
        $proposedScore = $this->decimalBetween($payload['proposed_score'] ?? '', 0, 100);
        if ($proposedScore <= 0 && (!isset($payload['proposed_score']) || trim((string) $payload['proposed_score']) === '')) {
            throw new \RuntimeException('Enter a valid proposed score.');
        }
        $difference = round($proposedScore - $weightedScore, 2);
        if (abs($difference) < 0.01) {
            throw new \RuntimeException('The proposed score must differ from the current weighted score.');
        }
        $maxAdjustment = $this->maxCalibrationAdjustmentPoints($brandId);
        if (abs($difference) - $maxAdjustment > 0.0001) {
            throw new \RuntimeException('The proposed adjustment exceeds the configured limit of ±' . rtrim(rtrim(number_format($maxAdjustment, 2, '.', ''), '0'), '.') . ' points.');
        }
        $reason = $this->cleanString($payload['reason'] ?? ($payload['adjustment_reason'] ?? ''), 1500);
        if (strlen(trim($reason)) < 8) {
            throw new \RuntimeException('Enter a meaningful adjustment reason with at least 8 characters.');
        }
        $now = date('Y-m-d H:i:s');
        $table = $this->tables['calibration_adjustments'];
        $newId = $this->dbInsertRow($table, array(
            'brand_id' => $brandId,
            'cycle_id' => (int) ($detail['cycle_id'] ?? 0),
            'assignment_id' => (int) ($detail['assignment_id'] ?? 0),
            'calibration_id' => $calibrationId,
            'weighted_score' => round($weightedScore, 2),
            'proposed_score' => round($proposedScore, 2),
            'difference_pct' => $difference,
            'reason' => $reason,
            'status' => 'proposed',
            'proposed_by_user_id' => $viewerUserId > 0 ? $viewerUserId : null,
            'proposed_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        // Only one active proposal can exist for a calibration revision.
        $this->executeAffectedStatement(
            "UPDATE {$table} SET status = 'superseded', superseded_by_adjustment_id = ?, updated_at = ? WHERE brand_id = ? AND calibration_id = ? AND status = 'proposed' AND id <> ?",
            array($newId > 0 ? $newId : null, $now, $brandId, $calibrationId, $newId)
        );
        $this->writeAppraisalAudit($brandId, $viewerUserId, 'appraisal_calibration.adjustment_proposed', array(
            'calibration_id' => $calibrationId,
            'weighted_score' => round($weightedScore, 2),
        ), array(
            'adjustment_id' => $newId,
            'proposed_score' => round($proposedScore, 2),
            'difference' => $difference,
            'reason' => $reason,
            'max_adjustment_pct' => $maxAdjustment,
        ), $meta);
        $rows = $this->fetchCalibrationAdjustmentRows($brandId, $calibrationId);
        return array(
            'adjustment' => $this->activeCalibrationAdjustmentFromRows($rows),
            'rows' => $rows,
            'selected_calibration' => $this->getCalibrationDetail($brandId, $calibrationId),
            'max_adjustment_pct' => $maxAdjustment,
        );
    });
}
}
