<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\CsatService;

/**
 * Token-gated CSAT survey page for email rating links.
 *
 * Uses the existing Customer Portal identity. The token is never enough on
 * its own when a different customer is signed in. Wrong customer, expired,
 * cancelled and already-submitted surveys all present as unavailable.
 *
 * PHP 7.4.33 compatible.
 */
class CsatSurveyController extends CustomerPortalBaseController
{
    public function show($token)
    {
        try {
            $context = $this->requirePortalContext();
            $service = new CsatService();
            $state = $this->surveyState($service, $token, $context);
            $preselect = (int) $this->request->getGet('rating');
            if ($preselect < 1 || $preselect > 5) {
                $preselect = 0;
            }

            if ($state['not_found']) {
                return $this->renderPortal(
                    'csat-survey',
                    'Survey',
                    array(
                        'portalContext' => $context,
                        'csatSurveyState' => $state,
                        'csatToken' => '',
                        'csatPreselect' => 0
                    )
                );
            }

            return $this->renderPortal(
                'csat-survey',
                'Rate your support',
                array(
                    'portalContext' => $context,
                    'csatSurveyState' => $state,
                    'csatToken' => (string) $token,
                    'csatPreselect' => $preselect
                )
            );
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'Choose a customer account before opening Customer Support.') {
                return redirect()->to(site_url('customer-support/portal/select-account'));
            }

            return $this->response
                ->setStatusCode(403)
                ->setBody($e->getMessage());
        }
    }


    protected function surveyState(CsatService $service, $token, array $context)
    {
        $notFound = array(
            'not_found' => true,
            'can_rate' => false,
            'submitted' => false,
            'expired' => false,
            'survey' => null,
            'response' => null
        );

        $survey = $service->findSurveyByToken($token);
        if (!$survey) {
            return $notFound;
        }

        $customerId = isset($context['customer_id']) ? (int) $context['customer_id'] : 0;
        if ($customerId <= 0 || (int) $survey['customer_id'] !== $customerId) {
            return $notFound;
        }

        $settings = $service->getSettings();
        $now = date('Y-m-d H:i:s');
        $status = isset($survey['status']) ? (string) $survey['status'] : '';
        $response = null;

        if ($status === 'SUBMITTED') {
            $response = \Api\V1\customerSupport\CsatSurveyApiController::responseForSurvey((int) $survey['id']);

            return array(
                'not_found' => false,
                'can_rate' => false,
                'submitted' => true,
                'expired' => false,
                'survey' => $survey,
                'response' => $response,
                'thank_you_message' => $settings['thank_you_message'],
                'rating_labels' => $settings['rating_labels']
            );
        }

        $expired = $status === 'EXPIRED'
            || $status === 'CANCELLED'
            || (!empty($survey['expires_at']) && $survey['expires_at'] < $now);

        $canRate = !$expired
            && in_array($status, array('SCHEDULED', 'SENT'), true)
            && (empty($survey['scheduled_at']) || $survey['scheduled_at'] <= $now)
            && !empty($settings['enabled']);

        return array(
            'not_found' => false,
            'can_rate' => $canRate,
            'submitted' => false,
            'expired' => $expired,
            'survey' => $survey,
            'response' => null,
            'comment_enabled' => !empty($settings['comment_enabled']),
            'rating_labels' => $settings['rating_labels'],
            'thank_you_message' => $settings['thank_you_message']
        );
    }
}
