<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\CompanyDocuments\CompanyDocumentModel;
use App\Services\HRMS\CompanyDocuments\CompanyDocumentService;

/**
 * Company Documents & Policies API.
 * PHP 7.4 compatible.
 */
class HRMSCompanyDocumentsApiController extends HRMSBaseController
{
    /** @var CompanyDocumentModel */
    protected $model;

    /** @var CompanyDocumentService */
    protected $service;

    public function __construct()
    {
        parent::__construct();
        $this->model = new CompanyDocumentModel();
        $this->service = new CompanyDocumentService($this->model);
    }

    public function list()
    {
        $guard = $this->guardAdminRead();
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        try {
            return $this->hrmsJsonSuccess(array(
                'documents' => $this->model->listDocuments($brandId, $this->requestFilters()),
                'categories' => CompanyDocumentModel::categories(),
            ), 'Documents loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'Company documents list failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load documents.', 500);
        }
    }

    public function summary()
    {
        $guard = $this->guardAdminRead();
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        try {
            return $this->hrmsJsonSuccess(array(
                'summary' => $this->model->summaryCounts($brandId),
            ), 'Summary loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'Company documents summary failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load summary.', 500);
        }
    }

    public function get($id = 0)
    {
        $guard = $this->guardAdminRead();
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $documentId = (int) $id;
        $document = $this->model->getDocument($brandId, $documentId);
        if ($document === null) {
            return $this->hrmsJsonError('Document not found.', 404);
        }

        return $this->hrmsJsonSuccess(array(
            'document' => $document,
            'versions' => $this->model->listVersions($brandId, $documentId),
        ), 'Document loaded.');
    }

    public function create()
    {
        $guard = $this->guardAdminManage();
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $actorId = $this->getHrmsUserId();
        $file = $this->request->getFile('document_file');
        if ($file === null) {
            $file = $this->request->getFile('file');
        }

        $data = $this->requestPayload();
        try {
            $result = $this->service->createDraftWithFile($brandId, $data, $actorId, $file);
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to create document.'), 422);
            }
            return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Draft created.'));
        } catch (\Throwable $e) {
            log_message('error', 'Company document create failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to create document.', 500);
        }
    }

    public function update_draft($id = 0)
    {
        $guard = $this->guardAdminManage();
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $actorId = $this->getHrmsUserId();
        $documentId = (int) $id;
        $file = $this->request->getFile('document_file');
        if ($file === null) {
            $file = $this->request->getFile('file');
        }
        $data = $this->requestPayload();
        $versionId = (int) ($data['version_id'] ?? 0);

        try {
            $result = $this->service->updateDraft($brandId, $documentId, $data, $actorId, $file, $versionId);
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to update draft.'), 422);
            }
            return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Draft updated.'));
        } catch (\Throwable $e) {
            log_message('error', 'Company document update failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to update draft.', 500);
        }
    }

    public function publish($id = 0)
    {
        $guard = $this->guardAdminManage();
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $actorId = $this->getHrmsUserId();
        $documentId = (int) $id;
        $data = $this->requestPayload();
        $versionId = (int) ($data['version_id'] ?? 0);
        if ($versionId <= 0) {
            $document = $this->model->getDocument($brandId, $documentId);
            $versionId = (int) (($document['current_version_id'] ?? 0));
        }
        if ($versionId <= 0) {
            return $this->hrmsJsonError('Select a version to publish.', 422);
        }

        try {
            $result = $this->service->publishVersion($brandId, $documentId, $versionId, $actorId);
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to publish.'), 422);
            }
            return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Published.'));
        } catch (\Throwable $e) {
            log_message('error', 'Company document publish failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to publish document.', 500);
        }
    }

    public function new_version($id = 0)
    {
        $guard = $this->guardAdminManage();
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $actorId = $this->getHrmsUserId();
        $documentId = (int) $id;
        $file = $this->request->getFile('document_file');
        if ($file === null) {
            $file = $this->request->getFile('file');
        }
        $data = $this->requestPayload();

        try {
            $result = $this->service->uploadNewVersion($brandId, $documentId, $data, $actorId, $file);
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to upload version.'), 422);
            }
            return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Version created.'));
        } catch (\Throwable $e) {
            log_message('error', 'Company document new version failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to create version.', 500);
        }
    }

    public function archive($id = 0)
    {
        $guard = $this->guardAdminManage();
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $actorId = $this->getHrmsUserId();
        try {
            $result = $this->service->archiveDocument($brandId, (int) $id, $actorId);
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to archive.'), 422);
            }
            return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Archived.'));
        } catch (\Throwable $e) {
            log_message('error', 'Company document archive failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to archive document.', 500);
        }
    }

    public function delete($id = 0)
    {
        $guard = $this->guardAdminManage();
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        try {
            $result = $this->service->deleteDocument($brandId, (int) $id);
            if (empty($result['success'])) {
                $notFound = stripos((string) ($result['message'] ?? ''), 'not found') !== false;
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to delete.'), $notFound ? 404 : 422);
            }
            return $this->hrmsJsonSuccess($result, 'Document deleted.');
        } catch (\Throwable $e) {
            log_message('error', 'Company document delete failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to delete document.', 500);
        }
    }

    public function versions($id = 0)
    {
        $guard = $this->guardAdminRead();
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $documentId = (int) $id;
        if ($this->model->getDocument($brandId, $documentId) === null) {
            return $this->hrmsJsonError('Document not found.', 404);
        }

        return $this->hrmsJsonSuccess(array(
            'versions' => $this->model->listVersions($brandId, $documentId),
        ), 'Versions loaded.');
    }

    public function acknowledgments($id = 0)
    {
        $guard = $this->guardAdminRead();
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $documentId = (int) $id;
        if ($this->model->getDocument($brandId, $documentId) === null) {
            return $this->hrmsJsonError('Document not found.', 404);
        }

        $filters = $this->requestFilters();
        return $this->hrmsJsonSuccess(array(
            'acknowledgments' => $this->model->listAcknowledgments($brandId, $documentId, $filters),
        ), 'Acknowledgments loaded.');
    }

    public function acknowledgments_export($id = 0)
    {
        $guard = $this->guardAdminRead();
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $documentId = (int) $id;
        $document = $this->model->getDocument($brandId, $documentId);
        if ($document === null) {
            return $this->hrmsJsonError('Document not found.', 404);
        }

        $rows = $this->model->listAcknowledgments($brandId, $documentId, $this->requestFilters());
        $filename = 'company-document-acknowledgments-' . $documentId . '.csv';
        $lines = array(array(
            'Employee Code',
            'Employee Name',
            'Branch',
            'Version ID',
            'Notification Status',
            'Viewed Status',
            'Acknowledgment Status',
            'Acknowledged At',
        ));
        foreach ($rows as $row) {
            $lines[] = array(
                (string) ($row['employee_code'] ?? ''),
                (string) ($row['employee_name'] ?? ''),
                (string) ($row['branch_name'] ?? ''),
                (string) ($row['version_id'] ?? ''),
                (string) ($row['notification_status'] ?? ''),
                (string) ($row['viewed_status'] ?? ''),
                (string) ($row['acknowledgment_status'] ?? ''),
                (string) ($row['acknowledged_at'] ?? ''),
            );
        }

        $csv = $this->csvFromRows($lines);
        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $this->safeDownloadName($filename) . '"')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($csv);
    }

    public function stream_file($versionId = 0)
    {
        $guard = $this->guardAdminRead();
        if ($guard !== null) {
            return $guard;
        }

        return $this->streamVersionResponse((int) $versionId, true, 'inline');
    }

    public function my_list()
    {
        $guard = $this->guardEmployee();
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $userId = $this->getHrmsUserId();
        try {
            return $this->hrmsJsonSuccess(array(
                'documents' => $this->model->listEmployeeDocuments($brandId, $userId),
            ), 'Documents loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'Employee company documents list failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load documents.', 500);
        }
    }

    public function my_get($id = 0)
    {
        $guard = $this->guardEmployee();
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $userId = $this->getHrmsUserId();
        $item = $this->model->getEmployeeDocument($brandId, $userId, (int) $id);
        if ($item === null) {
            return $this->hrmsJsonError('Document not found.', 404);
        }

        return $this->hrmsJsonSuccess(array('document' => $item), 'Document loaded.');
    }

    public function my_view($id = 0)
    {
        $guard = $this->guardEmployee();
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $userId = $this->getHrmsUserId();
        $data = $this->requestPayload();
        $versionId = (int) ($data['version_id'] ?? 0);
        if ($versionId <= 0) {
            $item = $this->model->getEmployeeDocument($brandId, $userId, (int) $id);
            $versionId = (int) (($item['version_id'] ?? 0));
        }
        if ($versionId <= 0) {
            return $this->hrmsJsonError('Version not found.', 404);
        }

        $result = $this->service->employeeView($brandId, $versionId, $userId);
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to record view.'), 403);
        }
        return $this->hrmsJsonSuccess($result, 'View recorded.');
    }

    public function my_acknowledge($id = 0)
    {
        $guard = $this->guardEmployee();
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $userId = $this->getHrmsUserId();
        $data = $this->requestPayload();
        $versionId = (int) ($data['version_id'] ?? 0);
        if ($versionId <= 0) {
            $item = $this->model->getEmployeeDocument($brandId, $userId, (int) $id);
            $versionId = (int) (($item['version_id'] ?? 0));
        }
        if ($versionId <= 0) {
            return $this->hrmsJsonError('Version not found.', 404);
        }

        $meta = array(
            'ip' => (string) ($this->request->getIPAddress() ?? ''),
            'user_agent' => substr((string) ($this->request->getUserAgent() ?? ''), 0, 255),
        );
        $result = $this->service->employeeAcknowledge($brandId, $versionId, $userId, $meta);
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to acknowledge.'), 422);
        }
        return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Acknowledged.'));
    }

    public function my_stream($versionId = 0)
    {
        $guard = $this->guardEmployee();
        if ($guard !== null) {
            return $guard;
        }

        $download = trim((string) ($this->request->getGet('download') ?? '')) === '1';
        return $this->streamVersionResponse((int) $versionId, false, $download ? 'attachment' : 'inline');
    }

    public function my_notifications()
    {
        $guard = $this->guardEmployee();
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $userId = $this->getHrmsUserId();
        return $this->hrmsJsonSuccess(array(
            'notifications' => $this->model->listUnreadNotifications($brandId, $userId),
        ), 'Notifications loaded.');
    }

    public function my_notification_read($id = 0)
    {
        $guard = $this->guardEmployee();
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $userId = $this->getHrmsUserId();
        $ok = $this->model->markNotificationRead($brandId, (int) $id, $userId);
        if (!$ok) {
            return $this->hrmsJsonError('Notification not found.', 404);
        }
        return $this->hrmsJsonSuccess(array('notification_id' => (int) $id), 'Notification marked read.');
    }

    private function streamVersionResponse(int $versionId, bool $adminScope, string $disposition)
    {
        $brandId = $this->getHrmsBrandId();
        $userId = $this->getHrmsUserId();
        if ($versionId <= 0) {
            return $this->hrmsJsonError('Invalid version.', 422);
        }

        $result = $this->service->streamVersion($brandId, $versionId, $userId, $adminScope);
        if (empty($result['success'])) {
            return $this->hrmsJsonError(
                (string) ($result['message'] ?? 'File not found.'),
                (int) ($result['status'] ?? 404)
            );
        }

        $name = $this->safeDownloadName((string) ($result['filename'] ?? 'document.bin'));
        $mime = (string) ($result['mime_type'] ?? 'application/octet-stream');
        if ($mime === '') {
            $mime = 'application/octet-stream';
        }

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', ($disposition === 'attachment' ? 'attachment' : 'inline') . '; filename="' . $name . '"')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody((string) ($result['binary'] ?? ''));
    }

    private function guardAdminRead()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) {
            return $login;
        }
        return $this->requireAnyHrmsPermission(array(
            'settings.manage',
            'settings.company.edit',
            'settings.view',
            'settings.company.view',
        ));
    }

    private function guardAdminManage()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) {
            return $login;
        }
        return $this->requireAnyHrmsPermission(array(
            'settings.manage',
            'settings.company.edit',
        ));
    }

    private function guardEmployee()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) {
            return $login;
        }

        $brandId = $this->getHrmsBrandId();
        $userId = $this->getHrmsUserId();
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0) {
            return $this->hrmsJsonError('Unable to resolve HRMS user.', 403);
        }
        return null;
    }

    private function requestPayload(): array
    {
        $post = $this->request->getPost();
        if (is_array($post) && !empty($post)) {
            return $post;
        }
        // Multipart uploads and URL-encoded actions are not JSON bodies.
        $contentType = strtolower($this->request->getHeaderLine('Content-Type'));
        if (strpos($contentType, 'application/json') !== false) {
            $json = $this->request->getJSON(true);
            return is_array($json) ? $json : array();
        }
        return array();
    }

    private function requestFilters(): array
    {
        return array(
            'status' => trim((string) ($this->request->getGet('status') ?? '')),
            'category' => trim((string) ($this->request->getGet('category') ?? '')),
            'q' => trim((string) ($this->request->getGet('q') ?? ($this->request->getGet('search') ?? ''))),
            'version_id' => (int) ($this->request->getGet('version_id') ?? 0),
            'branch_id' => trim((string) ($this->request->getGet('branch_id') ?? '')),
        );
    }

    private function csvFromRows(array $rows): string
    {
        $handle = fopen('php://temp', 'w+');
        if ($handle === false) {
            return '';
        }
        fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);
        return is_string($csv) ? $csv : '';
    }

    private function safeDownloadName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[^A-Za-z0-9._\-]+/', '_', $name);
        return $name !== '' ? $name : 'download.bin';
    }
}