<?php

namespace App\Services\HRMS\Appraisals;

use App\Models\HRMS\Appraisals\AppraisalReviewModel;

/**
 * Employee self-review use-case service.
 *
 * Owns draft/save/submit transaction orchestration while reusing the same
 * AppraisalReviewModel instance and shared appraisal transaction/status rules.
 *
 * PHP 7.4 compatible.
 */
class AppraisalReviewService extends AppraisalReviewModel
{

    public function saveSelfReviewDraft($brandId, int $viewerUserId, array $payload, array $meta = []): array
    {
        return $this->persistSelfReview($brandId, $viewerUserId, $payload, false, $meta);
    }


    public function submitSelfReview($brandId, int $viewerUserId, array $payload, array $meta = []): array
    {
        return $this->persistSelfReview($brandId, $viewerUserId, $payload, true, $meta);
    }


    private function persistSelfReview($brandId, int $viewerUserId, array $payload, bool $submit, array $meta = []): array
    {
        return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $payload, $submit, $meta) {
            return $this->persistSelfReviewInner($brandId, $viewerUserId, $payload, $submit, $meta);
        });
    }


    private function persistSelfReviewInner($brandId, int $viewerUserId, array $payload, bool $submit, array $meta = []): array
    {
        if (!$this->selfReviewSchemaStatus()['schema_ready']) {
            throw new \RuntimeException('Self review tables are not installed yet.');
        }
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        $assignmentId = (int) ($payload['assignment_id'] ?? ($payload['id'] ?? 0));
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $viewerUserId <= 0 || $assignmentId <= 0) {
            throw new \RuntimeException('Invalid self-review request.');
        }

        $detail = $this->getSelfReviewDetail($brandId, $viewerUserId, $assignmentId);
        if (!$detail) {
            throw new \RuntimeException('Self-review assignment was not found.');
        }
        $scale = is_array($detail['rating_scale'] ?? null) ? $detail['rating_scale'] : array();
        $this->assertValidRatingScale($scale, 'self-review rating input');
        if (!$this->selfReviewCanEdit((string) ($detail['status'] ?? ''))) {
            throw new \RuntimeException('This self review is locked and cannot be edited now.');
        }
        $this->assertAppraisalDateWindow($detail, 'self', $submit, $meta['viewer_context'] ?? array());
        $fromStatus = (string) ($detail['status'] ?? 'not_started');
        $toStatus = $submit ? 'self_submitted' : 'self_draft';
        $this->assertAppraisalStatusTransition('assignment', $fromStatus, $toStatus);

        $answersPayload = is_array($payload['answers'] ?? null) ? $payload['answers'] : array();
        if ($submit) { $this->assertRequiredAnswersComplete($detail['sections'] ?? array(), $answersPayload, 'Self review'); }
        $comments = $this->cleanString($payload['comments'] ?? '', 2000);
        $strengths = $this->cleanString($payload['strengths'] ?? '', 2000);
        $improvementAreas = $this->cleanString($payload['improvement_areas'] ?? '', 2000);
        $overallRating = $this->calculateSelfOverallRating($answersPayload);
        $now = date('Y-m-d H:i:s');

        $reviews = $this->tables['reviews'];
        $review = $this->getSelfReviewRow($brandId, $assignmentId);
        $reviewId = (int) ($review['id'] ?? 0);
        $reviewData = array(
            'brand_id' => $brandId,
            'cycle_id' => (int) ($detail['cycle_id'] ?? 0),
            'assignment_id' => $assignmentId,
            'review_type' => 'self',
            'reviewer_user_id' => $viewerUserId,
            'overall_rating' => $overallRating,
            'overall_score' => $overallRating,
            'strengths' => $strengths,
            'improvement_areas' => $improvementAreas,
            'comments' => $comments,
            'recommendation_json' => $this->encodeJson(array()),
            'status' => $submit ? 'submitted' : 'draft',
            'updated_at' => $now,
        );
        if ($submit) {
            $reviewData['submitted_at'] = $now;
        }

        if ($reviewId > 0) {
            unset($reviewData['brand_id'], $reviewData['cycle_id'], $reviewData['assignment_id'], $reviewData['review_type'], $reviewData['reviewer_user_id']);
            $this->dbUpdateRow($reviews, $reviewData, array('brand_id' => $brandId, 'id' => $reviewId));
        } else {
            $reviewData['created_at'] = $now;
            $reviewId = (int) $this->dbInsertRow($reviews, $reviewData);
        }

        $validQuestionIds = $this->selfReviewQuestionIds($brandId, (int) ($detail['template_id'] ?? 0));
        foreach ($answersPayload as $questionId => $answer) {
            $questionId = (int) $questionId;
            if ($questionId <= 0 || !isset($validQuestionIds[$questionId])) {
                continue;
            }
            $this->upsertSelfReviewAnswer($brandId, (int) ($detail['cycle_id'] ?? 0), $assignmentId, $reviewId, $questionId, is_array($answer) ? $answer : array());
        }

        $assignmentData = array('status' => $toStatus, 'updated_at' => $now);
        if ($submit) {
            $assignmentData['self_submitted_at'] = $now;
        }
        $this->dbUpdateRow($this->tables['assignments'], $assignmentData, array('brand_id' => $brandId, 'id' => $assignmentId, 'employee_user_id' => $viewerUserId));

        $saved = $this->getSelfReviewDetail($brandId, $viewerUserId, $assignmentId);
        $this->writeAppraisalAudit($brandId, $viewerUserId, $submit ? 'appraisal_self_review.submitted' : 'appraisal_self_review.saved', $detail, $saved ?: array(), $meta);
        return $saved ?: array();
    }
}
