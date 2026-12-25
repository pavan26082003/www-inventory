<?php

namespace Api\V1\customerSupport\Help;

use Api\V1\customerSupport\CustomerHelpController;

/**
 * Signed public-help JSON. No employee session is required.
 * The existing help-link session and token rules still apply.
 * PHP 7.4.33 compatible.
 */
class PublicHelpDataApiController extends CustomerHelpController
{
    public function show()
    {
        try {
            $payload = $this->publicHelpPayload($this->request);
            if ($payload === null) {
                return $this->response->setStatusCode(404)->setJSON(array(
                    'success' => false,
                    'message' => 'This help link is unavailable or has expired.'
                ));
            }

            return $this->response->setJSON(array('success' => true, 'data' => $payload));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(array(
                'success' => false,
                'message' => 'Unable to load help.'
            ));
        }
    }
}
