<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsEmailDeliveryModel;

/**
 * Step 15 SMTP / Email Delivery + External Share Hardening controller.
 * PHP 7.4.33 compatible.
 */
class DmsEmailDeliveryController extends DmsBaseController
{
    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function data()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.email_delivery.view', 'view_email_delivery_center');
            if ($denied !== null) { return $denied; }

            $model = new DmsEmailDeliveryModel();
            return $this->jsonSuccess($model->centerData($this->request->getGet() ?: array()));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function saveSmtpProfile()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.email_delivery.manage', 'save_smtp_profile');
            if ($denied !== null) { return $denied; }

            $model = new DmsEmailDeliveryModel();
            return $this->respondModelResult($model->saveSmtpProfile($this->collectPostPayload(), $this->userContext()));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function testSmtp()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.email_delivery.manage', 'test_smtp_profile');
            if ($denied !== null) { return $denied; }

            $model = new DmsEmailDeliveryModel();
            return $this->respondModelResult($model->testSmtp($this->collectPostPayload(), $this->userContext()));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function processQueue()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.email_delivery.manage', 'process_email_queue');
            if ($denied !== null) { return $denied; }

            $model = new DmsEmailDeliveryModel();
            return $this->respondModelResult($model->processQueue($this->collectPostPayload(), $this->userContext()));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function retryFailed()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.email_delivery.manage', 'retry_failed_email');
            if ($denied !== null) { return $denied; }

            $payload = $this->collectPostPayload();
            $model = new DmsEmailDeliveryModel();
            return $this->respondModelResult($model->retryFailed((int) ($payload['queue_id'] ?? 0)));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function approveExternalShare()
    {
        return $this->decideExternalShare('approve');
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function rejectExternalShare()
    {
        return $this->decideExternalShare('reject');
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function sendExternalShareEmail()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.email_delivery.manage', 'send_external_share_email');
            if ($denied !== null) { return $denied; }

            $payload = $this->collectPostPayload();
            $model = new DmsEmailDeliveryModel();
            return $this->respondModelResult($model->queueExternalShareEmail((int) ($payload['share_id'] ?? 0)));
        });
    }

    /**
     * @param string $decision
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    private function decideExternalShare($decision)
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }
        return $this->safeJson(function () use ($decision) {
            $denied = $this->requireDmsPermission('dms.sharing.external_approve', 'approve_external_share');
            if ($denied !== null) { return $denied; }

            $payload = $this->collectPostPayload();
            $model = new DmsEmailDeliveryModel();
            return $this->respondModelResult($model->decideExternalShare((int) ($payload['share_id'] ?? 0), $decision, $this->userContext(), (string) ($payload['notes'] ?? '')));
        });
    }
}
