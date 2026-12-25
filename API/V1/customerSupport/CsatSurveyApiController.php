<?php

namespace Api\V1\customerSupport;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class CsatSurveyApiController extends CsatSurveyController
{
    /**
     * @param int $surveyId
     * @return array|null
     */
    public static function responseForSurvey($surveyId)
    {
        return (new \App\Services\CustomerSupport\CsatService())->responseForSurvey($surveyId);
    }

    public function submit($token)
    {
        try {
            $context = $this->requirePortalContext();
            $service = new \App\Services\CustomerSupport\CsatService();
            $customerId = isset($context['customer_id']) ? (int) $context['customer_id'] : 0;
            $rating = (int) $this->request->getPost('rating');
            $comment = (string) $this->request->getPost('comment');

            $result = $service->submitByToken(
                $token,
                $rating,
                $comment,
                $customerId,
                'EMAIL'
            );

            if (empty($result['success'])) {
                return redirect()->to(site_url('customer-support/csat/' . rawurlencode((string) $token)))
                    ->with('customer_portal_error', isset($result['message']) ? $result['message'] : 'Feedback could not be saved.');
            }

            return redirect()->to(site_url('customer-support/csat/' . rawurlencode((string) $token)))
                ->with('customer_portal_success', isset($result['message']) ? $result['message'] : 'Thank you for your feedback.');
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'Choose a customer account before opening Customer Support.') {
                return redirect()->to(site_url('customer-support/portal/select-account'));
            }

            return $this->response
                ->setStatusCode(403)
                ->setBody($e->getMessage());
        }
    }
}
