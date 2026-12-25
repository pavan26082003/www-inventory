<?php

namespace Api\V1\customerSupport;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class CsatApiController extends CsatController
{

    public function saveSettings()
    {
        if (!$this->canCustomerSupport('csat.manage')) {
            return redirect()->to($this->tabUrl('settings'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();

            $post = $this->request->getPost() ?: array();
            $labels = array();
            for ($i = 1; $i <= 5; $i++) {
                $labels[$i] = isset($post['rating_label_' . $i])
                    ? trim((string) $post['rating_label_' . $i])
                    : '';
            }

            (new CsatService())->saveSettings(
                array(
                    'enabled' => !empty($post['enabled']),
                    'trigger_rule' => isset($post['trigger_rule']) ? $post['trigger_rule'] : 'RESOLVED_OR_CLOSED',
                    'send_delay_minutes' => isset($post['send_delay_minutes']) ? $post['send_delay_minutes'] : 0,
                    'expires_after_days' => isset($post['expires_after_days']) ? $post['expires_after_days'] : 7,
                    'low_rating_threshold' => isset($post['low_rating_threshold']) ? $post['low_rating_threshold'] : 2,
                    'happy_min_rating' => isset($post['happy_min_rating']) ? $post['happy_min_rating'] : 4,
                    'comment_enabled' => !empty($post['comment_enabled']),
                    'thank_you_message' => isset($post['thank_you_message']) ? $post['thank_you_message'] : '',
                    'email_delivery_enabled' => !empty($post['email_delivery_enabled']),
                    'portal_delivery_enabled' => !empty($post['portal_delivery_enabled']),
                    'rating_labels' => $labels
                ),
                $this->actorId()
            );

            return redirect()->to($this->tabUrl('settings'))
                ->with('customer_support_success', 'CSAT settings saved.');
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support CSAT settings error: ' . $e->getMessage());

            return redirect()->to($this->tabUrl('settings'))
                ->with('customer_support_error', 'CSAT settings could not be saved.');
        }
    }

    public function saveFollowUp()
    {
        if (!$this->canCustomerSupport('csat.follow_up')) {
            return redirect()->to($this->tabUrl('feedback'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();

            $surveyId = (int) $this->request->getPost('survey_id');
            $status = trim((string) $this->request->getPost('follow_up_status'));
            $note = trim((string) $this->request->getPost('follow_up_note'));

            $ok = (new CsatService())->updateFollowUp(
                $surveyId,
                $status,
                $note,
                $this->actorId()
            );

            if (!$ok) {
                return redirect()->to($this->tabUrl('feedback'))
                    ->with('customer_support_error', 'Follow-up could not be updated.');
            }

            return redirect()->to($this->tabUrl('feedback'))
                ->with('customer_support_success', 'Follow-up updated.');
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support CSAT follow-up error: ' . $e->getMessage());

            return redirect()->to($this->tabUrl('feedback'))
                ->with('customer_support_error', 'Follow-up could not be updated.');
        }
    }

    public function runWorker()
    {
        if (!$this->canCustomerSupport('csat.manage') && !$this->canCustomerSupport('csat.follow_up')) {
            return redirect()->to($this->tabUrl('overview'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $result = (new CsatWorkerService())->run(array('limit' => 100));

            return redirect()->to($this->tabUrl('overview'))
                ->with(
                    'customer_support_success',
                    'CSAT worker finished. Delivered '
                    . (int) $result['delivered']
                    . ', expired '
                    . (int) $result['expired']
                    . '.'
                );
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support CSAT worker (web) error: ' . $e->getMessage());

            return redirect()->to($this->tabUrl('overview'))
                ->with('customer_support_error', 'CSAT worker could not run.');
        }
    }
}
