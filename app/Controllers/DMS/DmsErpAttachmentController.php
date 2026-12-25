<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsErpAttachmentModel;

/**
 * DMS ERP attachment bridge controller.
 *
 * Provides reusable endpoints for HRMS, Finance, Procurement, Inventory, and
 * AMSERP attachment panels.
 * PHP 7.4.33 compatible.
 */
class DmsErpAttachmentController extends DmsBaseController
{
    /**
     * @return DmsErpAttachmentModel
     */
    private function attachmentModel()
    {
        return new DmsErpAttachmentModel();
    }

    /**
     * GET /dms/erp/attachments/panel-data
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function panelData()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.erp_attachments.view', 'erp_attachment_view');
            if ($denied !== null) { return $denied; }
            $filters = array(
                'module_name' => trim((string) ($this->request->getGet('module_name') ?: $this->request->getGet('module'))),
                'record_type' => trim((string) $this->request->getGet('record_type')),
                'record_id' => trim((string) $this->request->getGet('record_id')),
                'record_no' => trim((string) ($this->request->getGet('record_no') ?: $this->request->getGet('related_record_no'))),
                'record_title' => trim((string) $this->request->getGet('record_title')),
            );

            $result = $this->attachmentModel()->getPanelData($filters);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to load DMS attachment panel.'), 400, $result);
            }

            return $this->jsonSuccess($result, 200, 'DMS attachment panel loaded.');
        });
    }

    /**
     * GET /dms/erp/attachments/module-catalog
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function moduleCatalog()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.erp_attachments.view', 'erp_attachment_catalog');
            if ($denied !== null) { return $denied; }
            return $this->jsonSuccess($this->attachmentModel()->getModuleCatalog(), 200, 'DMS module catalog loaded.');
        });
    }

    /**
     * POST /dms/erp/attachments/link
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function link()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.erp_attachments.link', 'erp_attachment_link');
            if ($denied !== null) { return $denied; }
            $payload = $this->collectPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);
            if ($documentId > 0) {
                $denied = $this->requireDocumentPermission($documentId, 'manage', 'erp_record_link');
                if ($denied !== null) {
                    return $denied;
                }
            }
            $result = $this->attachmentModel()->linkDocument($payload);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to link document.'), 400, $result);
            }

            return $this->jsonSuccess($result, 200, 'Document linked to ERP record.');
        });
    }

    /**
     * POST /dms/erp/attachments/unlink
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function unlink()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.erp_attachments.link', 'erp_attachment_unlink');
            if ($denied !== null) { return $denied; }
            $payload = $this->collectPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);
            if ($documentId > 0) {
                $denied = $this->requireDocumentPermission($documentId, 'manage', 'erp_record_unlink');
                if ($denied !== null) {
                    return $denied;
                }
            }
            $result = $this->attachmentModel()->unlinkDocument($payload);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to unlink document.'), 400, $result);
            }

            return $this->jsonSuccess($result, 200, 'Document unlinked from ERP record.');
        });
    }

    /**
     * POST /dms/erp/attachments/register-external
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function registerExternal()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.erp_attachments.link', 'erp_attachment_register_external');
            if ($denied !== null) { return $denied; }
            $payload = $this->collectPayload();
            $result = $this->attachmentModel()->registerExternalDocument($payload);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to register document.'), 400, $result);
            }

            return $this->jsonSuccess($result, 200, 'Document registered in DMS.');
        });
    }

    /**
     * GET /dms/erp/attachments/embed-snippet
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function embedSnippet()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.erp_attachments.view', 'erp_attachment_embed_snippet');
            if ($denied !== null) { return $denied; }
            $module = trim((string) ($this->request->getGet('module') ?: 'HRMS'));
            $recordType = trim((string) ($this->request->getGet('record_type') ?: 'Employee'));
            $recordNo = trim((string) ($this->request->getGet('record_no') ?: 'EMP001'));

            $snippet = '<link rel="stylesheet" href="/dms_assets/css/dms-erp-attachments.css">' . "\n"
                . '<div data-dms-erp-attachments data-dms-api-base="/dms/" data-module="' . htmlspecialchars($module, ENT_QUOTES, 'UTF-8') . '" data-record-type="' . htmlspecialchars($recordType, ENT_QUOTES, 'UTF-8') . '" data-record-no="' . htmlspecialchars($recordNo, ENT_QUOTES, 'UTF-8') . '"></div>' . "\n"
                . '<script src="/dms_assets/js/dms-erp-attachments.js"></script>';

            return $this->jsonSuccess(array(
                'snippet' => $snippet,
                'notes' => 'Place this inside HRMS, Finance, Procurement, Inventory, or AMSERP record detail pages and replace module/record attributes dynamically.',
            ));
        });
    }

    /**
     * @return array
     */
    private function collectPayload()
    {
        $payload = $this->request->getPost();
        if (empty($payload)) {
            $json = $this->request->getJSON(true);
            if (is_array($json)) {
                $payload = $json;
            }
        }

        return is_array($payload) ? $payload : array();
    }
}
