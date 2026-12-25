<?php

namespace Api\V1\customerSupport;

/**
 * Trusted module endpoints for customer help links.
 * PHP 7.4.33 compatible.
 */
class HelpLinksApiController extends CustomerSupportApiBaseController
{
    public function issue()
    {
        $denied = $this->requireAuth('help_links:issue');
        if ($denied) {
            return $denied;
        }
        $body = $this->jsonBody();
        $result = (new \App\Services\CustomerSupport\CustomerHelpLinkService())->issue($this->auth, $body);
        if (empty($result['ok'])) {
            return $this->finish('help_links.issue', array(
                'success' => false,
                'http' => isset($result['http']) ? (int) $result['http'] : 422,
                'error' => array(
                    'code' => isset($result['code']) ? $result['code'] : 'ERROR',
                    'message' => isset($result['message']) ? $result['message'] : 'The help link could not be issued.'
                )
            ));
        }
        return $this->finish('help_links.issue', array(
            'success' => true,
            'http' => 201,
            'data' => $result['data']
        ), array(
            'record_id' => isset($body['record_id']) ? (string) $body['record_id'] : ''
        ));
    }

    public function revoke()
    {
        $denied = $this->requireAuth('help_links:revoke');
        if ($denied) {
            return $denied;
        }
        $body = $this->jsonBody();
        $result = (new \App\Services\CustomerSupport\CustomerHelpLinkService())->revokeBySource(
            $this->auth,
            isset($body['source_module']) ? $body['source_module'] : '',
            isset($body['record_type']) ? $body['record_type'] : '',
            isset($body['record_id']) ? $body['record_id'] : ''
        );
        if (empty($result['ok'])) {
            return $this->finish('help_links.revoke', array(
                'success' => false,
                'http' => isset($result['http']) ? (int) $result['http'] : 403,
                'error' => array(
                    'code' => isset($result['code']) ? $result['code'] : 'FORBIDDEN',
                    'message' => isset($result['message']) ? $result['message'] : 'The help link could not be revoked.'
                )
            ));
        }
        return $this->finish('help_links.revoke', array(
            'success' => true,
            'http' => 200,
            'data' => array('revoked' => (int) $result['revoked'])
        ));
    }
}
