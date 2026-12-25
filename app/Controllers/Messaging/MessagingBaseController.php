<?php

namespace App\Controllers\Messaging;

use App\Controllers\Security_Controller;
use App\Services\Messaging\MessagingIdentityService;

/**
 * Shared controller base for the module-neutral Messaging API.
 *
 * Identity comes only from trusted server session context bound by a host module.
 * Browser-provided sender IDs are ignored.
 *
 * PHP 7.4 compatible.
 */
class MessagingBaseController extends Security_Controller
{
    /** @var MessagingIdentityService */
    protected $messagingIdentity;

    public function __construct()
    {
        parent::__construct();
        $this->messagingIdentity = new MessagingIdentityService();
    }

    /**
     * @return array{brand_id:int,factor_user_id:int,source_module:string,display_name:string,email:string,profile_photo_path:string,bound_at:int}|null
     */
    protected function resolveMessagingRequestActor()
    {
        return $this->messagingIdentity->resolve();
    }

    protected function messagingIdentityError()
    {
        return $this->messagingJsonError(
            'Unable to resolve E-Factor Messaging identity. Open Messages from an authorized module and ensure factor_user_id is linked.',
            401
        );
    }

    protected function guardMessageRequest(string $action)
    {
        $actor = $this->resolveMessagingRequestActor();
        if ($actor === null) {
            return $this->messagingIdentityError();
        }

        $capabilities = isset($actor['capabilities']) && is_array($actor['capabilities'])
            ? $actor['capabilities']
            : array();
        if ($action === 'send' && empty($capabilities['send'])) {
            return $this->messagingJsonError('You do not have permission to send or manage messages.', 403);
        }
        if ($action === 'view' && empty($capabilities['view'])) {
            return $this->messagingJsonError('You do not have permission to view messages.', 403);
        }

        return null;
    }

    protected function messagingCaughtError(string $message, \Throwable $error, int $statusCode = 500)
    {
        $detail = trim($error->getMessage());
        $detail = preg_replace('/(password\s*[=:]\s*)\S+/i', '$1[redacted]', $detail);
        if (!is_string($detail) || $detail === '') {
            $detail = 'Unknown messaging error.';
        }
        if (strlen($detail) > 400) {
            $detail = substr($detail, 0, 400);
        }
        log_message('error', $message . ' ' . $detail);
        return $this->messagingJsonError($message, $statusCode, array(
            'debug' => $detail,
        ));
    }

    protected function messagingJsonSuccess(array $data = array(), string $message = 'Success')
    {
        return $this->response->setJSON(array(
            'success' => true,
            'message' => $message,
            'data' => $data,
        ));
    }

    protected function messagingJsonError(
        string $message = 'Something went wrong',
        int $statusCode = 400,
        array $data = array()
    ) {
        return $this->response
            ->setStatusCode($statusCode)
            ->setJSON(array(
                'success' => false,
                'message' => $message,
                'data' => $data,
            ));
    }
    protected function messagingHtmlError(string $message, int $statusCode = 400)
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setContentType('text/plain', 'UTF-8')
            ->setBody($message);
    }

}
