<?php

namespace App\Services\Hrms;

use App\Services\Dms\ModuleDocumentStorageRouter;

/**
 * Silent HRMS → DMS offer-letter synchronization via ModuleDocumentStorageRouter.
 * No UI; called from HRMSTalentModel after generate/issue.
 * When DMS is enabled the file is stored in DMS; when disabled HRMS keeps a local path.
 * PHP 7.4 compatible.
 */
class HrmsOfferLetterDmsSync
{
    /**
     * Sync issued (or re-issued) offer letter HTML to DMS when entitled.
     *
     * @param array $offer row from hrms_recruitment_offers (+ candidate fields if present)
     * @param int $actorUserId
     * @param bool $forceNewVersion when regenerating after already synced
     * @return array result from ModuleDocumentStorageRouter
     */
    public function syncOfferLetter(array $offer, $actorUserId = 0, $forceNewVersion = false)
    {
        $brandId = (int) ($offer['brand_id'] ?? 0);
        $offerId = (int) ($offer['id'] ?? 0);
        $html = trim((string) ($offer['offer_letter_html'] ?? ''));

        if ($brandId <= 0 || $offerId <= 0 || $html === '') {
            return array(
                'success' => true,
                'sync_status' => 'not_applicable',
                'message' => 'Offer letter content missing; skip DMS.',
            );
        }

        $status = strtolower((string) ($offer['offer_status'] ?? 'draft'));
        // Draft stays in HRMS only. Issue/accept triggers DMS.
        if (!in_array($status, array('sent', 'accepted'), true)) {
            return array(
                'success' => true,
                'sync_status' => 'not_applicable',
                'message' => 'Offer not issued yet; DMS sync deferred.',
            );
        }

        $candidateName = trim((string) ($offer['candidate_name'] ?? 'Candidate'));
        $recordNo = 'OFFER-' . $offerId;
        if (!empty($offer['application_id'])) {
            $recordNo = 'OFFER-' . $offerId . '-APP-' . (int) $offer['application_id'];
        }

        $dms = new \App\Services\Dms\ModuleDocumentStorageRouter();
        $existingId = (int) ($offer['offer_letter_document_id'] ?? 0);
        $result = $dms->storeDocument(array(
            'company_id' => $brandId,
            'brand_id' => $brandId,
            'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($offer['offered_branch_id'] ?? '') ?: null,
            'source_module' => 'HRMS',
            'source_record_type' => 'Offer',
            'source_record_id' => (string) $offerId,
            'source_record_number' => $recordNo,
            'document_type' => 'Offer Letter',
            'title' => 'Offer Letter - ' . ($candidateName !== '' ? $candidateName : ('Offer #' . $offerId)),
            'classification' => 'Confidential',
            'confidentiality' => 'Confidential',
            'generated_by' => (int) $actorUserId,
            'actor_user_id' => (int) $actorUserId,
            'subject_user_id' => (int) ($offer['candidate_id'] ?? 0),
            'html_content' => $html,
            'force_new_version' => $forceNewVersion || $existingId > 0,
            'existing_document_id' => $existingId > 0 ? $existingId : null,
            'dms_document_id' => $existingId > 0 ? $existingId : null,
            'department' => (string) ($offer['department_name'] ?? ''),
            'record_title' => $candidateName,
            'metadata' => array(
                'offer_id' => $offerId,
                'candidate_id' => (int) ($offer['candidate_id'] ?? 0),
                'application_id' => (int) ($offer['application_id'] ?? 0),
                'joining_date' => (string) ($offer['joining_date'] ?? ''),
                'employment_type' => (string) ($offer['employment_type'] ?? ''),
            ),
            'purpose' => 'Official issued offer letter',
        ));

        return $result;
    }
}
