<?php

namespace App\Services\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\RecruitmentApplicationFormModel;

/**
 * Canonical Recruitment candidate-form application service.
 * PHP 7.4 compatible.
 */
class RecruitmentApplicationFormService
{
    /** @var RecruitmentApplicationFormModel */
    protected $forms;

    public function __construct()
    {
        $this->forms = new RecruitmentApplicationFormModel();
    }

    public function overview($brandId): array
    {
        $links = $this->forms->getPublicForms($brandId, array('form_type' => 'candidate_application', 'limit' => 120));
        foreach ($links as &$row) {
            if (!empty($row['token'])) {
                $row['public_url'] = site_url('hrms/public/recruitment/form/' . rawurlencode((string) $row['token']));
            }
        }
        unset($row);

        $invites = $this->forms->getPublicFormEmailInvites($brandId, array('limit' => 120));
        foreach ($invites as &$invite) {
            if (!empty($invite['token'])) {
                $invite['public_url'] = site_url('hrms/public/recruitment/form/' . rawurlencode((string) $invite['token']));
            }
        }
        unset($invite);

        $submissions = $this->forms->getPublicFormSubmissions($brandId, array('limit' => 200));
        $candidateSubmissions = array_values(array_filter($submissions, function ($row) {
            return (string) ($row['form_type'] ?? $row['link_form_type'] ?? 'candidate_application') === 'candidate_application';
        }));

        return array(
            'links' => $links,
            'invites' => $invites,
            'template' => $this->forms->getCandidateFormTemplate($brandId),
            'summary' => array(
                'active_links' => $this->countStatus($links, 'status', 'active'),
                'invites' => count($invites),
                'failed_invites' => $this->countStatus($invites, 'mail_status', 'failed'),
                'submissions' => count($candidateSubmissions),
                'pending_inbox' => $this->countPendingSubmissions($candidateSubmissions),
            ),
        );
    }

    public function saveTemplate($brandId, int $actorUserId, array $payload): array
    {
        return $this->forms->saveCandidateFormTemplate($brandId, $actorUserId, $payload);
    }

    public function createLink($brandId, int $actorUserId, array $payload): array
    {
        $payload['form_type'] = 'candidate_application';
        $row = $this->forms->createPublicFormLink($brandId, $actorUserId, $payload);
        if (!empty($row['token'])) {
            $row['public_url'] = site_url('hrms/public/recruitment/form/' . rawurlencode((string) $row['token']));
        }
        return $row;
    }

    public function sendInvite($brandId, int $actorUserId, array $payload): array
    {
        $row = $this->forms->sendPublicFormEmailInvite($brandId, $actorUserId, $payload);
        if (!empty($row['token'])) {
            $row['public_url'] = site_url('hrms/public/recruitment/form/' . rawurlencode((string) $row['token']));
        }
        return $row;
    }

    public function resendInvite($brandId, int $inviteId, int $actorUserId): array
    {
        $row = $this->forms->resendPublicFormEmailInvite($brandId, $inviteId, $actorUserId);
        if (!empty($row['token'])) {
            $row['public_url'] = site_url('hrms/public/recruitment/form/' . rawurlencode((string) $row['token']));
        }
        return $row;
    }

    public function cancelInvite($brandId, int $inviteId, int $actorUserId): array
    {
        return $this->forms->cancelPublicFormEmailInvite($brandId, $inviteId, $actorUserId);
    }

    public function deleteInvite($brandId, int $inviteId, int $actorUserId): array
    {
        return $this->forms->deletePublicFormEmailInvite($brandId, $inviteId, $actorUserId);
    }

    public function cancelLink($brandId, int $linkId, int $actorUserId): array
    {
        return $this->forms->cancelPublicFormLink($brandId, $linkId, $actorUserId);
    }

    private function countStatus(array $rows, string $key, string $value): int
    {
        $count = 0;
        foreach ($rows as $row) {
            if ((string) ($row[$key] ?? '') === $value) { $count++; }
        }
        return $count;
    }

    private function countPendingSubmissions(array $rows): int
    {
        $count = 0;
        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? 'submitted');
            if (!in_array($status, array('converted','rejected','deleted'), true)) { $count++; }
        }
        return $count;
    }
}
