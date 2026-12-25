<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsEsignEvidenceModel;

/**
 * DMS Step 16: E-Sign Evidence + Certificate Center controller.
 * PHP 7.4.33 compatible.
 */
class DmsEsignEvidenceController extends DmsBaseController
{
    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function data()
    {
        $denied = $this->requireDmsPermission('dms.esign.evidence.view', 'view_esign_evidence_center');
        if ($denied !== null) {
            return $denied;
        }

        return $this->safeJson(function () {
            $model = new DmsEsignEvidenceModel();
            return $this->jsonSuccess($model->getEvidenceCenterData());
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function generateCertificate()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);

            $denied = $this->requireDmsPermission('dms.esign.certificate.generate', 'generate_esign_certificate', $documentId);
            if ($denied !== null) {
                return $denied;
            }
            if ($documentId > 0) {
                $docDenied = $this->requireDocumentPermission($documentId, 'manage', 'generate_esign_certificate');
                if ($docDenied !== null) {
                    return $docDenied;
                }
            }

            $model = new DmsEsignEvidenceModel();
            return $this->respondModelResult($model->generateCertificate($payload));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function rebuildEvidence()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);

            $denied = $this->requireDmsPermission('dms.esign.evidence.manage', 'rebuild_esign_evidence', $documentId);
            if ($denied !== null) {
                return $denied;
            }
            if ($documentId > 0) {
                $docDenied = $this->requireDocumentPermission($documentId, 'manage', 'rebuild_esign_evidence');
                if ($docDenied !== null) {
                    return $docDenied;
                }
            }

            $model = new DmsEsignEvidenceModel();
            return $this->respondModelResult($model->rebuildDocumentEvidence($payload));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function verifyCertificate()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.esign.certificate.verify', 'verify_esign_certificate');
            if ($denied !== null) {
                return $denied;
            }

            $payload = strtolower($this->request->getMethod()) === 'post'
                ? $this->collectPostPayload()
                : array(
                    'certificate_no' => (string) $this->request->getGet('certificate_no'),
                    'certificate_hash' => (string) $this->request->getGet('certificate_hash'),
                    'verifier_email' => (string) $this->request->getGet('verifier_email'),
                );

            $model = new DmsEsignEvidenceModel();
            return $this->respondModelResult($model->verifyCertificate($payload));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function revokeCertificate()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);

            $denied = $this->requireDmsPermission('dms.esign.certificate.revoke', 'revoke_esign_certificate', $documentId);
            if ($denied !== null) {
                return $denied;
            }
            if ($documentId > 0) {
                $docDenied = $this->requireDocumentPermission($documentId, 'manage', 'revoke_esign_certificate');
                if ($docDenied !== null) {
                    return $docDenied;
                }
            }

            $model = new DmsEsignEvidenceModel();
            return $this->respondModelResult($model->revokeCertificate($payload));
        });
    }

    /**
     * @param string $certificateNo
     * @return mixed
     */
    public function certificate($certificateNo)
    {
        $denied = $this->requireDmsPermission('dms.esign.certificate.verify', 'view_esign_certificate');
        if ($denied !== null) {
            return $denied;
        }

        $model = new DmsEsignEvidenceModel();
        $cert = $model->getCertificateForDisplay($certificateNo);
        if (empty($cert)) {
            return $this->response->setStatusCode(404)->setBody('Certificate not found.');
        }

        return view('dms/esign_certificate', array('certificate' => $cert));
    }
}
