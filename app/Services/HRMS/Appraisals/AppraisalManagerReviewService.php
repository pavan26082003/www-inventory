<?php

namespace App\Services\HRMS\Appraisals;

use App\Models\HRMS\Appraisals\AppraisalManagerReviewModel;

/**
 * Manager review use-case service.
 *
 * Owns manager draft/save/submit/send-back transaction orchestration while
 * reusing the same AppraisalManagerReviewModel instance and the shared appraisal
 * transaction/status/audit primitives.
 *
 * PHP 7.4 compatible.
 */
class AppraisalManagerReviewService extends AppraisalManagerReviewModel
{
    public function saveTeamReviewDraft($brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
        {
            return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $payload, $viewerContext, $meta) {
                $meta['viewer_context'] = $viewerContext;
                return $this->persistTeamReview($brandId, $viewerUserId, $payload, false, $viewerContext, $meta);
            });
        }

    public function submitTeamReview($brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
        {
            return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $payload, $viewerContext, $meta) {
                $meta['viewer_context'] = $viewerContext;
                return $this->persistTeamReview($brandId, $viewerUserId, $payload, true, $viewerContext, $meta);
            });
        }

    public function sendBackTeamReview($brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
        {
            return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $payload, $viewerContext, $meta) {
                return $this->sendBackTeamReviewInner($brandId, $viewerUserId, $payload, $viewerContext, $meta);
            });
        }

    private function sendBackTeamReviewInner($brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
        {
            if (!$this->teamReviewSchemaStatus()['schema_ready']) {
                throw new \RuntimeException('Team review tables are not installed yet.');
            }
            $assignmentId = (int) ($payload['assignment_id'] ?? ($payload['id'] ?? 0));
            $reason = $this->cleanString($payload['reason'] ?? ($payload['comments'] ?? ''), 2000);
            $destination = strtolower($this->cleanString($payload['send_back_to'] ?? 'employee', 30));
            $supportingNote = $this->cleanString($payload['supporting_note'] ?? '', 2000);
            if (!in_array($destination, array('employee', 'manager'), true)) {
                throw new \RuntimeException('Send-back destination must be employee or manager.');
            }
            if ($reason === '' || strlen($reason) < 10) {
                throw new \RuntimeException('Please enter a clear send-back reason with at least 10 characters.');
            }
            $detail = $this->getTeamReviewDetail($brandId, $viewerUserId, $assignmentId, $viewerContext);
            if (!$detail) {
                throw new \RuntimeException('Team review assignment was not found.');
            }
            if (!$this->teamReviewCanEdit((string) ($detail['status'] ?? ''))) {
                throw new \RuntimeException('This review cannot be sent back in its current status.');
            }
    
            $targetAssignmentStatus = $destination === 'manager' ? 'manager_draft' : 'sent_back_to_employee';
            $targetReviewStatus = $destination === 'manager' ? 'draft' : 'sent_back';
            $this->assertAppraisalStatusTransition(
                'assignment',
                (string) ($detail['status'] ?? 'self_submitted'),
                $targetAssignmentStatus
            );
    
            $now = date('Y-m-d H:i:s');
            $reviews = $this->tables['reviews'];
            $review = $this->getManagerReviewRow(\App\Services\HRMS\FactorOrganizationKey::id($brandId), $assignmentId);
            $reviewId = (int) ($review['id'] ?? 0);
            $recommendation = is_array($review['recommendation_json'] ?? null)
                ? $review['recommendation_json']
                : $this->decodeJsonArray($review['recommendation_json'] ?? null);
            $recommendation['sent_back_reason'] = $reason;
            $recommendation['send_back_to'] = $destination;
            $recommendation['supporting_note'] = $supportingNote;
            $recommendation['sent_back_at'] = $now;
    
            $reviewData = array(
                'brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($brandId),
                'cycle_id' => (int) ($detail['cycle_id'] ?? 0),
                'assignment_id' => $assignmentId,
                'review_type' => 'manager',
                'reviewer_user_id' => (int) $viewerUserId,
                'overall_rating' => $destination === 'manager' ? ($review['overall_rating'] ?? null) : null,
                'overall_score' => $destination === 'manager' ? ($review['overall_score'] ?? null) : null,
                'strengths' => $destination === 'manager' ? (string) ($review['strengths'] ?? '') : '',
                'improvement_areas' => $destination === 'manager' ? (string) ($review['improvement_areas'] ?? '') : '',
                'comments' => $reason,
                'recommendation_json' => $this->encodeJson($recommendation),
                'status' => $targetReviewStatus,
                'updated_at' => $now,
            );
            if ($reviewId > 0) {
                unset($reviewData['brand_id'], $reviewData['cycle_id'], $reviewData['assignment_id'], $reviewData['review_type']);
                $this->dbUpdateRow($reviews, $reviewData, array('brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($brandId), 'id' => $reviewId));
            } else {
                $reviewData['created_at'] = $now;
                $this->dbInsertRow($reviews, $reviewData);
            }
    
            $assignmentUpdate = array('status' => $targetAssignmentStatus, 'updated_at' => $now);
            if ($destination === 'manager') {
                $assignmentUpdate['manager_submitted_at'] = null;
            }
            $this->dbUpdateRow(
                $this->tables['assignments'],
                $assignmentUpdate,
                array('brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($brandId), 'id' => $assignmentId)
            );
    
            $saved = $this->getTeamReviewDetail($brandId, $viewerUserId, $assignmentId, $viewerContext);
            $event = $destination === 'manager'
                ? 'appraisal_team_review.reopened_for_manager'
                : 'appraisal_team_review.sent_back_to_employee';
            $this->writeAppraisalAudit(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $viewerUserId, $event, $detail, $saved ?: array(), $meta);
            return $saved ?: array();
        }

    private function persistTeamReview($brandId, int $viewerUserId, array $payload, bool $submit, array $viewerContext = [], array $meta = []): array
        {
            if (!$this->teamReviewSchemaStatus()['schema_ready']) {
                throw new \RuntimeException('Team review tables are not installed yet.');
            }
            $assignmentId = (int) ($payload['assignment_id'] ?? ($payload['id'] ?? 0));
            if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $viewerUserId <= 0 || $assignmentId <= 0) {
                throw new \RuntimeException('Invalid team-review request.');
            }
    
            $detail = $this->getTeamReviewDetail($brandId, $viewerUserId, $assignmentId, $viewerContext);
            if (!$detail) {
                throw new \RuntimeException('Team review assignment was not found.');
            }
            $scale = is_array($detail['rating_scale'] ?? null) ? $detail['rating_scale'] : array();
            $this->assertValidRatingScale($scale, 'manager review rating input');
            if (!$this->teamReviewCanEdit((string) ($detail['status'] ?? ''))) {
                throw new \RuntimeException('This team review is locked and cannot be edited now.');
            }
            $this->assertAppraisalDateWindow($detail, 'manager', $submit, $viewerContext);
            $this->assertAppraisalStatusTransition('assignment', (string) ($detail['status'] ?? 'self_submitted'), $submit ? 'manager_submitted' : 'manager_draft');
            if ($submit && (string) ($detail['self_review']['status'] ?? '') !== 'submitted') {
                throw new \RuntimeException('Employee self review must be submitted before submitting manager review for approval.');
            }
    
            $answersPayload = is_array($payload['answers'] ?? null) ? $payload['answers'] : array();
            if ($submit) { $this->assertRequiredAnswersComplete($detail['manager_sections'] ?? array(), $answersPayload, 'Manager review'); }
            $ratingScale = $this->teamRatingScaleFromDetail($detail);
            $submittedOverall = $payload['overall_rating'] ?? ($payload['manager_overall_rating'] ?? null);
            $hasSubmittedOverall = $submittedOverall !== null && trim((string) $submittedOverall) !== '';
            $questionAverageRating = $this->calculateSelfOverallRating($answersPayload);
            $previousOverall = $detail['manager_review']['overall_rating'] ?? null;
            $overallRating = null;
            if ($hasSubmittedOverall) {
                $overallRating = $this->decimalBetween($submittedOverall, (float) $ratingScale['min'], (float) $ratingScale['max']);
            } elseif ($previousOverall !== null && trim((string) $previousOverall) !== '') {
                $overallRating = $this->decimalBetween($previousOverall, (float) $ratingScale['min'], (float) $ratingScale['max']);
            } elseif (!$submit && $questionAverageRating !== null) {
                $overallRating = $this->decimalBetween($questionAverageRating, (float) $ratingScale['min'], (float) $ratingScale['max']);
            }
            if ($submit && $overallRating === null) {
                throw new \RuntimeException('Manager overall rating is required before submitting to HR.');
            }
            $comments = $this->cleanString($payload['comments'] ?? '', 2500);
            $strengths = $this->cleanString($payload['strengths'] ?? '', 2500);
            $improvementAreas = $this->cleanString($payload['improvement_areas'] ?? '', 2500);
            $recommendation = is_array($payload['recommendation'] ?? null) ? $payload['recommendation'] : array();
            $recommendation = array(
                'promotion' => $this->cleanString($recommendation['promotion'] ?? 'none', 40),
                'pip' => $this->cleanString($recommendation['pip'] ?? 'none', 40),
                'hike_band' => $this->cleanString($recommendation['hike_band'] ?? '', 80),
                'manager_note' => $this->cleanString($recommendation['manager_note'] ?? '', 1200),
                'question_average_rating' => $questionAverageRating,
                'overall_rating_source' => $hasSubmittedOverall ? 'manager_overall_input' : ($overallRating !== null ? 'existing_or_question_average' : 'not_rated'),
            );
            $now = date('Y-m-d H:i:s');
    
            $reviews = $this->tables['reviews'];
            $review = $this->getManagerReviewRow($brandId, $assignmentId);
            $reviewId = (int) ($review['id'] ?? 0);
            $reviewData = array(
                'brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($brandId),
                'cycle_id' => (int) ($detail['cycle_id'] ?? 0),
                'assignment_id' => $assignmentId,
                'review_type' => 'manager',
                'reviewer_user_id' => (int) $viewerUserId,
                'overall_rating' => $overallRating,
                'overall_score' => $overallRating,
                'strengths' => $strengths,
                'improvement_areas' => $improvementAreas,
                'comments' => $comments,
                'recommendation_json' => $this->encodeJson($recommendation),
                'status' => $submit ? 'submitted' : 'draft',
                'updated_at' => $now,
            );
            if ($submit) {
                $reviewData['submitted_at'] = $now;
            }
            if ($reviewId > 0) {
                unset($reviewData['brand_id'], $reviewData['cycle_id'], $reviewData['assignment_id'], $reviewData['review_type'], $reviewData['reviewer_user_id']);
                $this->dbUpdateRow($reviews, $reviewData, array('brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($brandId), 'id' => $reviewId));
            } else {
                $reviewData['created_at'] = $now;
                $reviewId = (int) $this->dbInsertRow($reviews, $reviewData);
            }
    
            $validQuestionIds = $this->reviewQuestionIdsForAudience($brandId, (int) ($detail['template_id'] ?? 0), array('manager','all'));
            foreach ($answersPayload as $questionId => $answer) {
                $questionId = (int) $questionId;
                if ($questionId <= 0 || !isset($validQuestionIds[$questionId])) {
                    continue;
                }
                $this->upsertSelfReviewAnswer($brandId, (int) ($detail['cycle_id'] ?? 0), $assignmentId, $reviewId, $questionId, is_array($answer) ? $answer : array());
            }
    
            $assignmentData = array('status' => $submit ? 'manager_submitted' : 'manager_draft', 'updated_at' => $now);
            if ($submit) {
                $assignmentData['manager_submitted_at'] = $now;
            }
            $this->dbUpdateRow($this->tables['assignments'], $assignmentData, array('brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($brandId), 'id' => $assignmentId));
            if ($submit) {
                $this->ensurePendingCalibration(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) ($detail['cycle_id'] ?? 0), $assignmentId, (int) ($detail['employee_user_id'] ?? 0), $overallRating, (int) $viewerUserId);
                $this->ensureApprovalDeskSteps(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) ($detail['cycle_id'] ?? 0), $assignmentId, (int) ($detail['employee_user_id'] ?? 0), (int) $viewerUserId);
            }
            $this->syncManagerRecommendations(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) ($detail['cycle_id'] ?? 0), $assignmentId, (int) ($detail['employee_user_id'] ?? 0), $recommendation, (int) $viewerUserId);
    
            $saved = $this->getTeamReviewDetail($brandId, $viewerUserId, $assignmentId, $viewerContext);
            $this->writeAppraisalAudit(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $viewerUserId, $submit ? 'appraisal_team_review.submitted' : 'appraisal_team_review.saved', $detail, $saved ?: array(), $meta);
            return $saved ?: array();
        }

    private function ensurePendingCalibration($brandId, int $cycleId, int $assignmentId, int $employeeUserId, ?float $managerRating, int $reviewerUserId): void
        {
            if (!$this->hasTable($this->tables['calibrations']) || $cycleId <= 0 || $assignmentId <= 0 || $employeeUserId <= 0) { return; }
            $existing = $this->fetchOne("SELECT id FROM {$this->tables['calibrations']} WHERE brand_id = ? AND assignment_id = ? LIMIT 1", array($brandId, $assignmentId));
            $data = array(
                'manager_rating' => $managerRating,
                'status' => 'pending',
                'updated_at' => date('Y-m-d H:i:s'),
            );
            if (!empty($existing['id'])) {
                $this->dbUpdateRow($this->tables['calibrations'], $data, array('brand_id' => $brandId, 'id' => (int) $existing['id']));
                return;
            }
            $data = array_merge(array(
                'brand_id' => $brandId,
                'cycle_id' => $cycleId,
                'assignment_id' => $assignmentId,
                'employee_user_id' => $employeeUserId,
                'manager_rating' => $managerRating,
                'calibrated_by_user_id' => null,
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
            ), array());
            $this->dbInsertRow($this->tables['calibrations'], $data);
        }

}
