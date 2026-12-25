<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsSignatureRoutingModel;

/**
 * Smart signature routing endpoints.
 * PHP 7.4.33 compatible.
 */
class DmsSignatureRoutingController extends DmsBaseController
{
    /** @return \CodeIgniter\HTTP\ResponseInterface|mixed */
    public function evaluate()
    {
        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            if (empty($payload)) { $payload = (array) $this->request->getPost(); }
            $model = new DmsSignatureRoutingModel();
            return $this->jsonSuccess($model->evaluate($payload));
        });
    }

    /** @return \CodeIgniter\HTTP\ResponseInterface|mixed */
    public function confirm()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }
        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            if (empty($payload)) { $payload = (array) $this->request->getPost(); }
            $documentId = (int) ($payload['document_id'] ?? 0);
            if ($documentId <= 0) {
                return $this->jsonError('Document ID is required.');
            }
            $denied = $this->requireDmsPermission('dms.esign.send', 'confirm_auto_signature_route', $documentId);
            if ($denied !== null) { return $denied; }
            $model = new DmsSignatureRoutingModel();
            return $this->respondModelResult($model->confirmRoute($documentId, $payload));
        });
    }

    /** @return \CodeIgniter\HTTP\ResponseInterface|mixed */
    public function manualRequest()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }
        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            if (empty($payload)) { $payload = (array) $this->request->getPost(); }
            $documentId = (int) ($payload['document_id'] ?? 0);
            if ($documentId <= 0) {
                return $this->jsonError('Document ID is required.');
            }
            $denied = $this->requireDmsPermission('dms.esign.send', 'manual_signature_request', $documentId);
            if ($denied !== null) { return $denied; }
            $model = new DmsSignatureRoutingModel();
            return $this->respondModelResult($model->manualRequest($documentId, $payload));
        });
    }
}
