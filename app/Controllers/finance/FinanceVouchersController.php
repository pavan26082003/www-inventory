<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceVouchersModel;
use App\Services\finance\FinanceUserFilesStorage;
use App\Services\finance\FinanceVoucherImportExtractor;

class FinanceVouchersController extends Finance_BaseController
{
    protected FinanceVouchersModel $voucherModel;

    public function __construct()
    {
        parent::__construct();
        $this->voucherModel = new FinanceVouchersModel();
    }

    public function index()
    {
        if (!$this->request->isAJAX()) {
            return $this->renderFinanceIndexShell('vouchers');
        }

        return $this->renderFinancePartial('vouchers', $this->getFinanceBaseViewData(array(
            'page' => array('slug' => 'vouchers', 'title' => 'Accounting', 'subtitle' => 'Groups → Ledgers → Voucher Entry → Day Book → Reports'),
            'slug' => 'vouchers',
        )));
    }

    public function rows($type = 'payment')
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('vouchers', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $type = strtolower(trim((string) $type));
            $companyId = $this->resolveCompanyId();

            return $this->financeJsonSuccess(
                $this->voucherModel->getVouchers($companyId, $type),
                'Voucher rows loaded.'
            );
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    public function show($id = null)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('vouchers', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $id = (int) $id;
            $companyId = $this->resolveCompanyId();
            $row = $this->voucherModel->getVoucherWithLines($companyId, $id);

            if (!$row) {
                return $this->financeJsonError('Voucher not found.', 404);
            }

            return $this->financeJsonSuccess($row, 'Voucher loaded.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    public function detail($id = null)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('vouchers', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $result = $this->voucherModel->getVoucherDetail($this->resolveCompanyId(), (int) $id);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Voucher detail not found.'), 404, $result);
            }

            return $this->financeJsonSuccess($result['detail'] ?? array(), 'Voucher detail loaded.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    public function accounts()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('vouchers', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            return $this->financeJsonSuccess(
                $this->voucherModel->getAccounts($this->resolveCompanyId()),
                'Accounts loaded.'
            );
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    /**
     * Type-specific voucher schema (Phase 3).
     */
    public function schema($type = 'payment')
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('vouchers', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $service = new \App\Services\finance\FinanceVoucherSchemaService();
            $postingControl = new \App\Services\finance\FinancePostingControlService();
            $companyId = $this->resolveCompanyId();
            $mode = $postingControl->getPostingMode($companyId);
            $controls = array(
                'posting_mode' => $mode,
                'requires_approval' => $postingControl->requiresApproval($companyId) ? 1 : 0,
            );
            if (strtolower(trim((string) $type)) === 'list' || strtolower(trim((string) $type)) === 'all') {
                return $this->financeJsonSuccess(array(
                    'schemas' => $service->listSchemas(),
                    'posting_controls' => $controls,
                ), 'Voucher schemas loaded.');
            }
            $schema = $service->getSchema($type);
            if (is_array($schema)) {
                $schema['posting_controls'] = $controls;
            }
            return $this->financeJsonSuccess($schema, 'Voucher schema loaded.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    /**
     * Accounting preview = posting draft (Phase 3). Same builder as save/post.
     */
    public function preview()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('vouchers', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (!is_array($payload)) {
            $payload = array();
        }

        try {
            $payload['company_id'] = $this->resolveCompanyId();
            $service = new \App\Services\finance\FinanceVoucherPostingDraftService();
            $result = $service->build($payload);
            return $this->financeJsonSuccess(array(
                'draft' => isset($result['draft']) ? $result['draft'] : array(),
                'preview' => isset($result['preview']) ? $result['preview'] : array(),
                'schema' => isset($result['schema']) ? $result['schema'] : array(),
                'valid' => !empty($result['valid']),
            ), (string) ($result['message'] ?? 'Accounting preview ready.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    /**
     * PO / GRN / invoice match display (Phase 5) from Finance intake + item snapshots.
     */
    public function matchDisplay($id = null)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('vouchers', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $companyId = $this->resolveCompanyId();
            $voucher = $this->voucherModel->getVoucherWithLines($companyId, (int) $id);
            if (!$voucher) {
                return $this->financeJsonError('Voucher not found.', 404);
            }
            $service = new \App\Services\finance\FinanceVoucherMatchDisplayService();
            $result = $service->buildForVoucher($companyId, $voucher, $voucher['item_lines'] ?? array());
            return $this->financeJsonSuccess($result, 'Match display loaded.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    public function save()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (!is_array($payload)) {
            $payload = array();
        }

        $isEdit = !empty($payload['id']);
        $willPost = isset($payload['status']) && strtolower((string) $payload['status']) === 'posted';
        // Posting requires vouchers.post; draft create/edit keep create/edit.
        $permissionCheck = $this->requireFinancePermission(
            'vouchers',
            $willPost ? 'post' : ($isEdit ? 'edit' : 'create')
        );
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $payload['company_id'] = $this->resolveCompanyId();
            $payload['created_by'] = $this->resolveUserId();
            $payload['updated_by'] = $this->resolveUserId();
            $payload['posted_by'] = $this->resolveUserId();

            // Same posting draft as Accounting Preview — block invalid save/post early.
            $draftService = new \App\Services\finance\FinanceVoucherPostingDraftService();
            $draftResult = $draftService->assertValid($payload);
            if (!empty($draftResult['draft']['save_payload']) && is_array($draftResult['draft']['save_payload'])) {
                $payload = array_merge($payload, $draftResult['draft']['save_payload']);
                $payload['company_id'] = $this->resolveCompanyId();
                $payload['created_by'] = $this->resolveUserId();
                $payload['updated_by'] = $this->resolveUserId();
                $payload['posted_by'] = $this->resolveUserId();
            }

            $result = $this->voucherModel->saveVoucher($payload);
            $bankPayment = null;
            if (isset($payload['status']) && strtolower((string) $payload['status']) === 'posted' && is_array($result)) {
                $bankPayment = $this->tryQueueBankPaymentForPostedVoucher($result, $this->resolveUserId());
                if ($bankPayment !== null) {
                    $result['bank_payment'] = $bankPayment;
                }
            }

            $message = (isset($payload['status']) && strtolower((string) $payload['status']) === 'posted')
                ? 'Voucher posted successfully, General Ledger entries were created and related modules were synced.'
                : 'Voucher saved as draft.';
            if (isset($payload['status']) && strtolower((string) $payload['status']) === 'posted') {
                $postingControl = new \App\Services\finance\FinancePostingControlService();
                if ($postingControl->requiresApproval((int) $payload['company_id'])) {
                    $message = 'Voucher saved as draft. Posting mode requires approval before General Ledger posting.';
                }
            }
            if (is_array($bankPayment) && !empty($bankPayment['row']) && !empty($bankPayment['created'])) {
                $message .= ' Bank payment request is now available in Banking & Cash queue.';
            } elseif (is_array($bankPayment) && !empty($bankPayment['duplicate'])) {
                $message .= ' Bank payment request already exists in Banking & Cash queue.';
            }

            return $this->financeJsonSuccess($result, $message);
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    public function post($id = null)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('vouchers', 'post');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $result = $this->voucherModel->postVoucher(
                $this->resolveCompanyId(),
                (int) $id,
                $this->resolveUserId()
            );
            $bankPayment = is_array($result) ? $this->tryQueueBankPaymentForPostedVoucher($result, $this->resolveUserId()) : null;
            if (is_array($result) && $bankPayment !== null) {
                $result['bank_payment'] = $bankPayment;
            }

            $message = 'Voucher posted successfully, General Ledger entries were created and related modules were synced.';
            if (is_array($bankPayment) && !empty($bankPayment['row']) && !empty($bankPayment['created'])) {
                $message .= ' Bank payment request is now available in Banking & Cash queue.';
            } elseif (is_array($bankPayment) && !empty($bankPayment['duplicate'])) {
                $message .= ' Bank payment request already exists in Banking & Cash queue.';
            }

            return $this->financeJsonSuccess($result, $message);
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    public function approve($id = null)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('vouchers', 'approve');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $payload = $this->request->getJSON(true);
            if (!is_array($payload)) {
                $payload = $this->request->getPost();
            }
            if (!is_array($payload)) {
                $payload = array();
            }
            $note = isset($payload['note']) ? trim((string) $payload['note']) : '';
            $alsoPost = !empty($payload['also_post']) || !empty($payload['post_after_approve']);
            $companyId = $this->resolveCompanyId();
            $userId = $this->resolveUserId();

            $result = $this->voucherModel->approveVoucher(
                $companyId,
                (int) $id,
                $userId,
                $note
            );

            $message = 'Voucher approved. Click Post to send it to the General Ledger.';
            if ($alsoPost && $this->hasFinancePermission('vouchers.post')) {
                $posted = $this->voucherModel->postVoucher($companyId, (int) $id, $userId);
                $bankPayment = is_array($posted) ? $this->tryQueueBankPaymentForPostedVoucher($posted, $userId) : null;
                if (is_array($posted) && $bankPayment !== null) {
                    $posted['bank_payment'] = $bankPayment;
                }
                $result = is_array($posted) ? $posted : $result;
                $message = 'Voucher approved and posted to the General Ledger.';
                if (is_array($bankPayment) && !empty($bankPayment['row']) && !empty($bankPayment['created'])) {
                    $message .= ' Bank payment request is now available in Banking & Cash queue.';
                }
            } elseif ($alsoPost && !$this->hasFinancePermission('vouchers.post')) {
                $message = 'Voucher approved, but you do not have permission to post. Ask a user with Post access to post it to the General Ledger.';
            }

            return $this->financeJsonSuccess($result, $message);
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    public function reject($id = null)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('vouchers', 'approve');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $payload = $this->request->getJSON(true);
            if (!is_array($payload)) {
                $payload = $this->request->getPost();
            }
            if (!is_array($payload)) {
                $payload = array();
            }
            $note = isset($payload['note']) ? trim((string) $payload['note']) : '';
            $result = $this->voucherModel->rejectVoucher($this->resolveCompanyId(), (int) $id, $this->resolveUserId(), $note);
            return $this->financeJsonSuccess($result, 'Voucher rejected.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    public function reverse($id = null)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('vouchers', 'edit');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $payload = $this->request->getJSON(true);
            if (!is_array($payload)) {
                $payload = $this->request->getPost();
            }
            if (!is_array($payload)) {
                $payload = array();
            }

            $reason = isset($payload['reason']) ? trim((string) $payload['reason']) : null;
            $result = $this->voucherModel->reverseVoucher(
                $this->resolveCompanyId(),
                (int) $id,
                $this->resolveUserId(),
                $reason
            );

            return $this->financeJsonSuccess($result, 'Voucher reversed with contra journal and offsetting GL entries.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    public function cancelDraft($id = null)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('vouchers', 'edit');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $payload = $this->request->getJSON(true);
            if (!is_array($payload)) {
                $payload = $this->request->getPost();
            }
            if (!is_array($payload)) {
                $payload = array();
            }

            $reason = isset($payload['reason']) ? trim((string) $payload['reason']) : null;
            $result = $this->voucherModel->cancelDraftVoucher(
                $this->resolveCompanyId(),
                (int) $id,
                $this->resolveUserId(),
                $reason
            );

            return $this->financeJsonSuccess($result, 'Draft voucher cancelled successfully.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    public function delete($id = null)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('vouchers', 'delete');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $this->voucherModel->deleteVoucher($this->resolveCompanyId(), (int) $id);

            return $this->financeJsonSuccess(null, 'Voucher deleted successfully.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    public function imports()
    {
        try {
            $companyId = $this->getCompanyId();

            return $this->response->setJSON(array(
                'status' => true,
                'data' => $this->voucherModel->getVoucherImports($companyId, 12)
            ));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(array(
                'status' => false,
                'message' => $e->getMessage()
            ));
        }
    }

    public function importUpload()
    {
        try {
            $file = $this->request->getFile('voucher_file');

            if (!$file || !$file->isValid()) {
                return $this->response->setStatusCode(422)->setJSON(array(
                    'status' => false,
                    'message' => 'Please upload a valid voucher file.'
                ));
            }

            $allowedExtensions = array(
                'xlsx', 'xls', 'csv', 'pdf',
                'jpg', 'jpeg', 'png', 'webp', 'bmp', 'tif', 'tiff', 'gif', 'heic', 'heif',
                'doc', 'docx', 'odt', 'rtf', 'txt',
            );
            $extension = strtolower((string) $file->getClientExtension());

            if (!in_array($extension, $allowedExtensions, true)) {
                return $this->response->setStatusCode(422)->setJSON(array(
                    'status' => false,
                    'message' => 'Invalid file type. Allowed: Excel, CSV, PDF, images, Word/ODT/RTF and TXT files.'
                ));
            }

            $maxSizeBytes = 12 * 1024 * 1024;
            if ((int) $file->getSize() > $maxSizeBytes) {
                return $this->response->setStatusCode(422)->setJSON(array(
                    'status' => false,
                    'message' => 'File is too large. Maximum allowed size is 12 MB.'
                ));
            }

            $companyId = $this->getCompanyId();
            $userId = $this->getUserId();
            $importType = strtolower(trim((string) $this->request->getPost('import_type')));
            $voucherType = strtolower(trim((string) $this->request->getPost('voucher_type')));
            $reviewNotes = trim((string) $this->request->getPost('review_notes'));

            if (!in_array($importType, array('excel', 'csv', 'pdf', 'image', 'word', 'manual', 'other'), true)) {
                $importType = $this->detectImportType($extension);
            }

            if (!in_array($voucherType, array('payment', 'receipt', 'journal', 'contra', 'purchase', 'sales', 'debit_note', 'credit_note', 'opening'), true)) {
                $voucherType = '';
            }

            $externalUserId = (int) $this->getMainWebsiteUserId();
            if ($externalUserId <= 0) {
                $context = $this->getFinanceContext();
                $externalUserId = (int) ($context['external_user_id'] ?? 0);
            }

            $storage = new FinanceUserFilesStorage();
            $newName = $file->getRandomName();
            $stored = $storage->storeUploadedFile($file, $externalUserId, 'voucher_imports', $newName);

            $storedFullPath = $stored['absolute_path'];
            $importCode = 'VIMP-' . date('YmdHis') . '-' . random_int(100, 999);
            $hash = is_file($storedFullPath) ? hash_file('sha256', $storedFullPath) : null;
            $prefill = $this->buildVoucherPrefill($storedFullPath, $extension, $voucherType, $reviewNotes);

            $import = $this->voucherModel->createVoucherImport(array(
                'company_id' => $companyId,
                'branch_id' => null,
                'import_code' => $importCode,
                'import_type' => $importType,
                'original_filename' => $file->getClientName(),
                'stored_filename' => $stored['stored_name'],
                'stored_path' => $stored['relative_path'],
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
                'file_hash' => $hash,
                'status' => 'review_pending',
                'review_notes' => $reviewNotes,
                'extracted_json' => json_encode(array(
                    'voucher_type' => isset($prefill['voucher_type']) ? $prefill['voucher_type'] : $voucherType,
                    'file_extension' => $extension,
                    'direct_to_form' => true,
                    'human_review_required' => true,
                    'prefill' => $prefill,
                    'message' => 'Imported file is attached to the voucher form. Human review is required before saving or posting.'
                )),
                'uploaded_by' => $userId,
                'uploaded_at' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s')
            ));

            $fileUrl = '';
            if (is_array($import) && !empty($import['id'])) {
                $fileUrl = site_url('finance/vouchers/import-file/' . (int) $import['id']);
            }

            return $this->response->setJSON(array(
                'status' => true,
                'message' => 'Voucher file uploaded. Review the prefilled voucher form before saving or posting.',
                'data' => array(
                    'import' => $import,
                    'prefill' => $prefill,
                    'file_url' => $fileUrl
                )
            ));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(422)->setJSON(array(
                'status' => false,
                'message' => $e->getMessage()
            ));
        }
    }

    public function importFile($id = null)
    {
        try {
            $id = (int) $id;
            $companyId = $this->getCompanyId();
            $import = $this->voucherModel->getVoucherImport($companyId, $id);

            if (!$import) {
                return $this->response->setStatusCode(404)->setBody('Import file not found.');
            }

            $storedPath = isset($import['stored_path']) ? (string) $import['stored_path'] : '';
            $storage = new FinanceUserFilesStorage();
            $fullPath = $storage->resolveAbsolutePath($storedPath);

            if ($fullPath === '' || !is_file($fullPath)) {
                return $this->response->setStatusCode(404)->setBody('Stored file missing from server.');
            }

            $mimeType = !empty($import['mime_type']) ? $import['mime_type'] : 'application/octet-stream';
            $filename = !empty($import['original_filename']) ? $import['original_filename'] : basename($fullPath);

            return $this->response
                ->setHeader('Content-Type', $mimeType)
                ->setHeader('Content-Disposition', 'inline; filename="' . str_replace('"', '', $filename) . '"')
                ->setBody(file_get_contents($fullPath));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setBody($e->getMessage());
        }
    }

    public function rejectImport($id = null)
    {
        try {
            $id = (int) $id;
            $companyId = $this->getCompanyId();
            $userId = $this->getUserId();

            $this->voucherModel->rejectVoucherImport($companyId, $id, $userId);

            return $this->response->setJSON(array(
                'status' => true,
                'message' => 'Voucher import rejected successfully.'
            ));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(422)->setJSON(array(
                'status' => false,
                'message' => $e->getMessage()
            ));
        }
    }

    private function tryQueueBankPaymentForPostedVoucher(array $voucher, $userId)
    {
        try {
            $status = strtolower((string) ($voucher['status'] ?? ''));
            if ($status !== 'posted') {
                return null;
            }

            $companyId = (int) ($voucher['company_id'] ?? $this->resolveCompanyId());
            if ($companyId <= 0) {
                return null;
            }

            $sourceType = strtolower(trim((string) ($voucher['source_type'] ?? '')));
            $sourceId = (int) ($voucher['source_id'] ?? 0);
            $sourceResult = null;

            if ($sourceId > 0 && $sourceType === 'finance_posting_request') {
                $sourceResult = $this->tryAutoCreateBankPaymentFromPosting($companyId, $sourceId, (int) $userId);
            } elseif ($sourceId > 0 && $sourceType === 'finance_request') {
                $sourceResult = $this->tryAutoCreateBankPaymentFromFinanceRequest($companyId, $sourceId, (int) $userId);
                // Approve-only / non-payment finance requests must NOT fall through to
                // voucher-type heuristics (purchase vouchers were incorrectly queued).
                if (is_array($sourceResult) && !empty($sourceResult['bank_not_required'])) {
                    return $sourceResult;
                }
            }

            if (is_array($sourceResult) && (!empty($sourceResult['created']) || !empty($sourceResult['duplicate']) || !empty($sourceResult['row']))) {
                return $sourceResult;
            }

            return $this->tryCreateBankPaymentFromPostedVoucher($voucher, (int) $userId);
        } catch (\Throwable $e) {
            log_message('error', 'Voucher bank payment queue sync failed: ' . $e->getMessage());
        }

        return null;
    }

    private function tryCreateBankPaymentFromPostedVoucher(array $voucher, $userId)
    {
        $companyId = (int) ($voucher['company_id'] ?? $this->resolveCompanyId());
        $voucherId = (int) ($voucher['id'] ?? 0);
        if ($companyId <= 0 || $voucherId <= 0 || !$this->voucherNeedsOutgoingBankPayment($voucher)) {
            return null;
        }

        $db = \Config\Finance_Database::ci();
        $this->ensureBankPaymentTable($db);
        if (!$db->tableExists('finance_bank_payment_requests')) {
            return null;
        }

        $existing = $db->table('finance_bank_payment_requests')
            ->where('company_id', $companyId)
            ->where('voucher_id', $voucherId)
            ->where('status !=', 'cancelled')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        if ($existing) {
            return array('success' => true, 'message' => 'Bank payment request already exists for this voucher.', 'duplicate' => true, 'created' => false, 'row' => $existing);
        }

        $amount = $this->voucherPaymentAmount($voucher);
        if ($amount <= 0) {
            return null;
        }

        $now = date('Y-m-d H:i:s');
        $insert = array(
            'company_id' => $companyId,
            'branch_id' => isset($voucher['branch_id']) && $voucher['branch_id'] !== '' ? (int) $voucher['branch_id'] : null,
            'posting_request_id' => strtolower((string) ($voucher['source_type'] ?? '')) === 'finance_posting_request' ? (int) ($voucher['source_id'] ?? 0) : null,
            'finance_request_id' => strtolower((string) ($voucher['source_type'] ?? '')) === 'finance_request' ? (int) ($voucher['source_id'] ?? 0) : null,
            'payment_request_no' => $this->generateVoucherBankPaymentNo($db, $companyId),
            'source_module' => (string) ($voucher['source_module'] ?? 'finance'),
            'source_ref_no' => (string) ($voucher['reference_no'] ?? $voucher['voucher_no'] ?? ('VCH-' . $voucherId)),
            'event_type' => $this->bankEventTypeFromVoucher($voucher),
            'payee_type' => $this->bankPayeeTypeFromVoucher($voucher),
            'payee_id' => null,
            'payee_name' => $this->voucherPayeeName($voucher),
            'amount' => $amount,
            'payment_mode' => (string) ($voucher['payment_mode'] ?? 'NEFT'),
            'pay_from_account' => 'Main Bank Account',
            'payment_date' => date('Y-m-d'),
            'due_date' => !empty($voucher['voucher_date']) ? (string) $voucher['voucher_date'] : date('Y-m-d'),
            'status' => 'ready',
            'remarks' => 'Auto-created from posted payable voucher ' . (string) ($voucher['voucher_no'] ?? ''),
            'payload_json' => json_encode(array('voucher' => $voucher)),
            'voucher_id' => $voucherId,
            'voucher_no' => (string) ($voucher['voucher_no'] ?? ''),
            'created_by' => $userId > 0 ? $userId : null,
            'created_at' => $now,
            'updated_at' => $now,
        );

        $fields = $db->getFieldNames('finance_bank_payment_requests');
        $filtered = array();
        foreach ($insert as $key => $value) {
            if (in_array($key, $fields, true)) {
                $filtered[$key] = $value;
            }
        }

        $ok = $db->table('finance_bank_payment_requests')->insert($filtered);
        if ($ok === false || $db->error()['code']) {
            $error = $db->error();
            log_message('error', 'Voucher bank payment queue insert failed. MySQL #' . $error['code'] . ': ' . $error['message']);
            return null;
        }

        $id = (int) $db->insertID();
        $row = $db->table('finance_bank_payment_requests')->where('id', $id)->get()->getRowArray();
        return array('success' => true, 'message' => 'Bank payment request created from posted voucher.', 'created' => true, 'duplicate' => false, 'row' => $row);
    }

    private function voucherNeedsOutgoingBankPayment(array $voucher)
    {
        $voucherType = strtolower((string) ($voucher['voucher_type'] ?? ''));
        $text = strtolower(trim(
            (string) ($voucher['voucher_type'] ?? '') . ' ' .
            (string) ($voucher['source_module'] ?? '') . ' ' .
            (string) ($voucher['source_type'] ?? '') . ' ' .
            (string) ($voucher['reference_no'] ?? '') . ' ' .
            (string) ($voucher['party_name'] ?? '') . ' ' .
            (string) ($voucher['narration'] ?? '')
        ));

        // Spend / purchase approvals are approve-only — never auto-queue bank payment.
        if (
            strpos($text, 'finance_approval') !== false
            || strpos($text, 'purchase_approval') !== false
            || strpos($text, 'purchase_spend_approval') !== false
            || strpos($text, 'approve only') !== false
            || strpos($text, 'approve-only') !== false
        ) {
            return false;
        }

        // If voucher is linked to a finance request that does not require bank, skip.
        $sourceType = strtolower(trim((string) ($voucher['source_type'] ?? '')));
        $sourceId = (int) ($voucher['source_id'] ?? 0);
        if ($sourceType === 'finance_request' && $sourceId > 0) {
            try {
                $db = \Config\Finance_Database::ci();
                if ($db->tableExists('finance_requests')) {
                    $req = $db->table('finance_requests')
                        ->select('request_type, request_scope, bank_required, payment_required')
                        ->where('id', $sourceId)
                        ->get()
                        ->getRowArray();
                    if (is_array($req)) {
                        $reqType = strtolower(trim((string) ($req['request_type'] ?? '')));
                        if (
                            $reqType === 'procurement_finance_approval'
                            || strpos($reqType, 'finance_approval') !== false
                            || strpos($reqType, 'purchase_approval') !== false
                            || (int) ($req['bank_required'] ?? 0) !== 1
                            || strtolower((string) ($req['request_scope'] ?? '')) !== 'external'
                        ) {
                            // Only hard-skip when clearly approve-only or bank not required.
                            if (
                                $reqType === 'procurement_finance_approval'
                                || strpos($reqType, 'finance_approval') !== false
                                || strpos($reqType, 'purchase_approval') !== false
                                || (int) ($req['bank_required'] ?? 0) !== 1
                            ) {
                                return false;
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Fall through to type heuristics.
            }
        }

        if (in_array($voucherType, array('sales', 'receipt', 'credit_note'), true)) {
            return false;
        }
        if (strpos($text, 'sales') !== false || strpos($text, 'customer invoice') !== false || strpos($text, 'receivable') !== false) {
            return false;
        }
        if (in_array($voucherType, array('purchase', 'payment'), true)) {
            return true;
        }
        foreach (array('procurement', 'purchase', 'vendor', 'supplier', 'payable', 'payment', 'salary', 'payroll', 'tax', 'tds', 'gst payable', 'asset purchase', 'refund to customer') as $needle) {
            if (strpos($text, $needle) !== false) {
                return true;
            }
        }
        return false;
    }

    private function voucherPaymentAmount(array $voucher)
    {
        foreach (array('amount', 'total_credit', 'total_debit') as $field) {
            if (isset($voucher[$field]) && (float) $voucher[$field] > 0) {
                return round((float) $voucher[$field], 2);
            }
        }
        return 0.0;
    }

    private function voucherPayeeName(array $voucher)
    {
        $payee = trim((string) ($voucher['party_name'] ?? ''));
        if ($payee !== '') {
            return $payee;
        }
        $source = strtolower((string) ($voucher['source_module'] ?? ''));
        return strpos($source, 'payroll') !== false || strpos($source, 'hrms') !== false ? 'Payroll Beneficiary' : 'Vendor / Payee';
    }

    private function bankPayeeTypeFromVoucher(array $voucher)
    {
        $text = strtolower((string) ($voucher['source_module'] ?? '') . ' ' . (string) ($voucher['narration'] ?? ''));
        if (strpos($text, 'payroll') !== false || strpos($text, 'salary') !== false || strpos($text, 'hrms') !== false) {
            return 'employee';
        }
        if (strpos($text, 'tax') !== false || strpos($text, 'gst') !== false || strpos($text, 'tds') !== false) {
            return 'government';
        }
        return 'vendor';
    }

    private function bankEventTypeFromVoucher(array $voucher)
    {
        $text = strtolower((string) ($voucher['source_module'] ?? '') . ' ' . (string) ($voucher['narration'] ?? '') . ' ' . (string) ($voucher['voucher_type'] ?? ''));
        if (strpos($text, 'payroll') !== false || strpos($text, 'salary') !== false) {
            return 'payroll_payment';
        }
        if (strpos($text, 'tax') !== false || strpos($text, 'gst') !== false || strpos($text, 'tds') !== false) {
            return 'tax_payment';
        }
        if (strpos($text, 'asset') !== false) {
            return 'asset_purchase_payment';
        }
        if (strpos($text, 'payment') !== false && strpos($text, 'purchase') === false && strpos($text, 'procurement') === false) {
            return 'payment';
        }
        return 'purchase_invoice';
    }

    private function generateVoucherBankPaymentNo($db, $companyId)
    {
        $prefix = 'BP-' . date('Ymd') . '-';
        $count = 0;
        try {
            $count = (int) $db->table('finance_bank_payment_requests')
                ->where('company_id', (int) $companyId)
                ->like('payment_request_no', $prefix, 'after')
                ->countAllResults();
        } catch (\Throwable $e) {
            $count = 0;
        }
        return $prefix . str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);
    }

    private function buildVoucherPrefill($filePath, $extension, $voucherType, $reviewNotes)
    {
        $voucherType = strtolower(trim((string) $voucherType));
        $userSelectedType = in_array($voucherType, array('payment', 'receipt', 'journal', 'contra', 'purchase', 'sales', 'debit_note', 'credit_note', 'opening'), true)
            ? $voucherType
            : '';
        if ($userSelectedType === '') {
            $voucherType = 'payment';
        }

        $prefill = array(
            'voucher_type' => $voucherType,
            'voucher_date' => date('Y-m-d'),
            'party_name' => '',
            'reference_no' => '',
            'payment_mode' => $voucherType === 'journal' ? 'Journal' : ($voucherType === 'contra' ? 'Internal Transfer' : 'Bank Transfer'),
            'debit_account_name' => '',
            'debit_account_code' => '',
            'credit_account_name' => '',
            'credit_account_code' => '',
            'amount' => '',
            'narration' => $reviewNotes,
            'source_module' => '',
            'source_type' => '',
            'source_id' => '',
            'lines' => array(),
            'extracted_rows' => array(),
            'warning' => '',
            'extraction_status' => 'manual_required'
        );

        $extractionMeta = array('warning' => '', 'source' => '');
        $rows = $this->readImportRows($filePath, $extension, $extractionMeta);
        if (empty($rows)) {
            $ext = strtolower((string) $extension);
            if (in_array($ext, array('xlsx', 'xls'), true)) {
                $prefill['warning'] = 'Excel file was uploaded, but no voucher rows were extracted. Make sure the first sheet has header names like voucher_type, voucher_date, reference_no, party_name, account_name, debit and credit.';
            } elseif (!empty($extractionMeta['warning'])) {
                $prefill['warning'] = (string) $extractionMeta['warning'];
            } else {
                $prefill['warning'] = 'Could not extract voucher fields from this file. The file is attached; fill the voucher form manually.';
            }
            return $prefill;
        }

        $prefill['extracted_rows'] = $rows;

        $first = isset($rows[0]) && is_array($rows[0]) ? $rows[0] : array();
        $headerNames = array_keys($first);
        $lowerHeaders = array_map('strtolower', $headerNames);

        if (in_array('group name', $lowerHeaders, true) && (in_array('ledger - opening balance', $lowerHeaders, true) || in_array('ledger opening balance', $lowerHeaders, true))) {
            $prefill['warning'] = 'This file looks like a ledger/account master import, not a voucher transaction file. It is attached here, but voucher values were not posted automatically.';
            $prefill['party_name'] = $this->firstValue($first, array('name'));
            $prefill['narration'] = trim(($reviewNotes !== '' ? $reviewNotes . "\n" : '') . 'Imported file appears to contain ledger master data. Verify before creating a voucher.');
            return $prefill;
        }

        $selectedRows = $this->selectVoucherRowsForPrefill($rows);
        if (empty($selectedRows)) {
            $selectedRows = array($first);
        }

        $firstSelected = isset($selectedRows[0]) && is_array($selectedRows[0]) ? $selectedRows[0] : array();
        $detectedType = strtolower($this->firstValueFromRows($selectedRows, array('voucher type', 'type', 'voucher_type')));
        if ($userSelectedType === '') {
            if (strpos($detectedType, 'receipt') !== false) {
                $prefill['voucher_type'] = 'receipt';
                $prefill['payment_mode'] = 'UPI';
            } elseif (strpos($detectedType, 'journal') !== false) {
                $prefill['voucher_type'] = 'journal';
                $prefill['payment_mode'] = 'Journal';
            } elseif (strpos($detectedType, 'contra') !== false) {
                $prefill['voucher_type'] = 'contra';
                $prefill['payment_mode'] = 'Internal Transfer';
            } elseif (strpos($detectedType, 'purchase') !== false || strpos($detectedType, 'vendor') !== false) {
                $prefill['voucher_type'] = 'purchase';
                $prefill['payment_mode'] = 'Credit / Payable';
            } elseif (strpos($detectedType, 'sales') !== false || strpos($detectedType, 'customer invoice') !== false) {
                $prefill['voucher_type'] = 'sales';
                $prefill['payment_mode'] = 'Credit / Receivable';
            } elseif (strpos($detectedType, 'payment') !== false) {
                $prefill['voucher_type'] = 'payment';
                $prefill['payment_mode'] = 'Bank Transfer';
            }
        } else {
            $prefill['voucher_type'] = $userSelectedType;
        }

        $date = $this->normalizeImportDate($this->firstValueFromRows($selectedRows, array('voucher date', 'voucher_date', 'date', 'bill date', 'bill - date', 'transaction date')));
        if ($date !== '') {
            $prefill['voucher_date'] = $date;
        }

        $prefill['reference_no'] = $this->firstValueFromRows($selectedRows, array('reference no', 'reference_no', 'ref no', 'reference', 'invoice no', 'invoice_no', 'bill no', 'bill - name', 'voucher no', 'voucher_no'));
        $prefill['party_name'] = $this->firstValueFromRows($selectedRows, array('party name', 'party_name', 'party', 'vendor', 'supplier', 'customer', 'paid to', 'received from', 'particulars', 'name'));
        $mode = $this->firstValueFromRows($selectedRows, array('payment mode', 'payment_mode', 'mode'));
        if ($mode !== '') {
            $prefill['payment_mode'] = $mode;
        }

        $prefill['source_module'] = $this->firstValueFromRows($selectedRows, array('source module', 'source_module'));
        $prefill['source_type'] = $this->firstValueFromRows($selectedRows, array('source type', 'source_type'));
        $prefill['source_id'] = $this->firstValueFromRows($selectedRows, array('source id', 'source_id'));

        $narration = $this->firstValueFromRows($selectedRows, array('narration', 'description', 'remarks', 'notes'));
        $prefill['narration'] = trim(($reviewNotes !== '' ? $reviewNotes . "\n" : '') . $narration);

        $debitTotal = 0;
        $creditTotal = 0;
        $debitAccount = array('name' => '', 'code' => '');
        $creditAccount = array('name' => '', 'code' => '');
        $lines = array();

        foreach ($selectedRows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $accountName = $this->firstValue($row, array('account name', 'account_name', 'ledger name', 'ledger_name', 'ledger', 'account', 'particulars', 'debit account', 'debit_account', 'credit account', 'credit_account'));
            $accountCode = $this->firstValue($row, array('account code', 'account_code', 'ledger code', 'ledger_code'));
            $debit = (float) $this->normalizeAmount($this->firstValue($row, array('debit', 'debit amount', 'debit_amount', 'dr', 'dr amount', 'dr_amount')));
            $credit = (float) $this->normalizeAmount($this->firstValue($row, array('credit', 'credit amount', 'credit_amount', 'cr', 'cr amount', 'cr_amount')));

            if ($accountName === '' && $debit <= 0 && $credit <= 0) {
                continue;
            }

            if ($debit > 0) {
                $debitTotal += $debit;
                if ($debitAccount['name'] === '' && $accountName !== '') {
                    $debitAccount = array('name' => $accountName, 'code' => $accountCode);
                }
            }

            if ($credit > 0) {
                $creditTotal += $credit;
                if ($creditAccount['name'] === '' && $accountName !== '') {
                    $creditAccount = array('name' => $accountName, 'code' => $accountCode);
                }
            }

            if ($accountName !== '' && ($debit > 0 || $credit > 0)) {
                $lines[] = array(
                    'account_name' => $accountName,
                    'account_code' => $accountCode,
                    'description' => $prefill['narration'],
                    'debit' => number_format($debit, 2, '.', ''),
                    'credit' => number_format($credit, 2, '.', '')
                );
            }
        }

        $directAmount = $this->normalizeAmount($this->firstValue($firstSelected, array('amount', 'voucher amount', 'voucher_amount', 'bill amount', 'bill_amount', 'bill - amount', 'paid amount', 'paid_amount', 'received amount', 'received_amount')));
        if ($debitTotal > 0 || $creditTotal > 0) {
            $prefill['amount'] = number_format(max($debitTotal, $creditTotal), 2, '.', '');
        } elseif ($directAmount !== '') {
            $prefill['amount'] = $directAmount;
        }

        if ($debitAccount['name'] !== '') {
            $prefill['debit_account_name'] = $debitAccount['name'];
            $prefill['debit_account_code'] = $debitAccount['code'];
        } else {
            $prefill['debit_account_name'] = $this->firstValue($firstSelected, array('debit account', 'debit_account', 'debit ledger', 'debit_ledger', 'paid to account', 'expense account', 'to account'));
        }

        if ($creditAccount['name'] !== '') {
            $prefill['credit_account_name'] = $creditAccount['name'];
            $prefill['credit_account_code'] = $creditAccount['code'];
        } else {
            $prefill['credit_account_name'] = $this->firstValue($firstSelected, array('credit account', 'credit_account', 'credit ledger', 'credit_ledger', 'bank account', 'cash account', 'from account'));
        }

        if (!empty($lines)) {
            $prefill['lines'] = $lines;
        }

        $sourceHint = '';
        if (!empty($firstSelected['extraction source'])) {
            $sourceHint = (string) $firstSelected['extraction source'];
        } elseif (!empty($extractionMeta['source'])) {
            $sourceHint = (string) $extractionMeta['source'];
        }

        $ext = strtolower((string) $extension);
        if (in_array($ext, array('xlsx', 'xls', 'csv'), true)) {
            $prefill['extraction_status'] = 'prefilled_from_excel';
        } elseif (in_array($ext, array('pdf', 'doc', 'docx', 'txt'), true)) {
            $prefill['extraction_status'] = 'prefilled_from_document';
        } elseif (in_array($ext, array('jpg', 'jpeg', 'png', 'webp', 'bmp', 'tif', 'tiff', 'gif'), true)) {
            $prefill['extraction_status'] = 'prefilled_from_image';
        } else {
            $prefill['extraction_status'] = 'prefilled_from_file';
        }

        if (!empty($extractionMeta['warning'])) {
            $prefill['warning'] = (string) $extractionMeta['warning'];
        } elseif (count($rows) > count($selectedRows) && in_array($ext, array('xlsx', 'xls', 'csv'), true)) {
            $prefill['warning'] = 'File contains multiple voucher groups. The first voucher group was prefilled. Review before saving/posting.';
        } elseif ($debitTotal > 0 && $creditTotal > 0 && abs($debitTotal - $creditTotal) > 0.01) {
            $prefill['warning'] = 'Debit and credit totals from the imported file are not equal. Review the voucher before posting.';
        } elseif ($sourceHint !== '' && in_array($ext, array('pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx'), true)) {
            $filled = array_filter(array(
                $prefill['amount'] !== '',
                $prefill['party_name'] !== '',
                $prefill['reference_no'] !== '',
                $prefill['voucher_date'] !== '',
            ));
            if (count($filled) < 2) {
                $prefill['warning'] = 'Partial data was extracted from the file (' . $sourceHint . '). Please verify and complete the voucher fields before saving.';
            } else {
                $prefill['warning'] = 'Fields were auto-filled from the uploaded file (' . $sourceHint . '). Please verify before saving or posting.';
            }
        }

        return $prefill;
    }

    private function selectVoucherRowsForPrefill(array $rows)
    {
        $groups = array();
        $fallbackKey = 'first';

        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                continue;
            }

            $ref = $this->firstValue($row, array('reference no', 'reference_no', 'ref no', 'reference', 'invoice no', 'invoice_no', 'voucher no', 'voucher_no'));
            $type = $this->firstValue($row, array('voucher type', 'voucher_type', 'type'));
            $date = $this->firstValue($row, array('voucher date', 'voucher_date', 'date', 'transaction date'));
            $key = trim(strtolower($type . '|' . $ref));

            if ($key === '|') {
                $key = $fallbackKey;
            }

            if (!isset($groups[$key])) {
                $groups[$key] = array(
                    'rows' => array(),
                    'first_index' => (int) $index,
                    'debit' => 0,
                    'credit' => 0,
                    'date' => $date
                );
            }

            $groups[$key]['rows'][] = $row;
            $groups[$key]['debit'] += (float) $this->normalizeAmount($this->firstValue($row, array('debit', 'debit amount', 'debit_amount', 'dr', 'dr amount', 'dr_amount')));
            $groups[$key]['credit'] += (float) $this->normalizeAmount($this->firstValue($row, array('credit', 'credit amount', 'credit_amount', 'cr', 'cr amount', 'cr_amount')));
        }

        if (empty($groups)) {
            return array();
        }

        foreach ($groups as $group) {
            if ($group['debit'] > 0 && $group['credit'] > 0 && abs($group['debit'] - $group['credit']) <= 0.01) {
                return $group['rows'];
            }
        }

        foreach ($groups as $group) {
            return $group['rows'];
        }

        return array();
    }

    private function readImportRows($filePath, $extension, array &$extractionMeta)
    {
        $extension = strtolower((string) $extension);

        if ($extension === 'csv') {
            return $this->readDelimitedRows($filePath);
        }

        if ($extension === 'xlsx' || $extension === 'xls') {
            return $this->readSpreadsheetRows($filePath, $extension);
        }

        // TXT can be delimited OR free-form voucher text.
        if ($extension === 'txt') {
            $rows = $this->readDelimitedRows($filePath);
            if (!empty($rows) && count(array_keys($rows[0])) >= 2) {
                return $rows;
            }
        }

        $extractor = new FinanceVoucherImportExtractor();
        $textResult = $extractor->extractText((string) $filePath, $extension);
        $extractionMeta['warning'] = (string) ($textResult['warning'] ?? '');
        $extractionMeta['source'] = (string) ($textResult['source'] ?? '');

        $text = trim((string) ($textResult['text'] ?? ''));
        if ($text === '') {
            return array();
        }

        return array($extractor->parseFieldsFromText($text, $extension, $extractionMeta['source']));
    }

    private function readSpreadsheetRows($filePath, $extension)
    {
        if (!is_file($filePath)) {
            return array();
        }

        if (class_exists('\\PhpOffice\\PhpSpreadsheet\\IOFactory')) {
            try {
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
                $sheet = $spreadsheet->getSheet(0);
                $rawRows = $sheet->toArray(null, true, true, false);
                return $this->rowsFromMatrix($rawRows);
            } catch (\Throwable $e) {
                // Fall back to the built-in XLSX reader below.
            }
        }

        if (strtolower((string) $extension) === 'xlsx') {
            return $this->readXlsxRows($filePath);
        }

        return array();
    }

    private function rowsFromMatrix(array $matrix)
    {
        $headers = array();
        $rows = array();

        foreach ($matrix as $raw) {
            if (!is_array($raw)) {
                continue;
            }

            $clean = array();
            foreach ($raw as $value) {
                $clean[] = trim((string) $value);
            }

            if (count(array_filter($clean, 'strlen')) === 0) {
                continue;
            }

            if (empty($headers)) {
                foreach ($clean as $header) {
                    $headers[] = $this->normalizeImportHeader($header);
                }
                continue;
            }

            $row = array();
            foreach ($headers as $index => $header) {
                if ($header === '') {
                    continue;
                }
                $row[$header] = isset($clean[$index]) ? $clean[$index] : '';
            }
            $rows[] = $row;

            if (count($rows) >= 100) {
                break;
            }
        }

        return $rows;
    }

    private function readDelimitedRows($filePath)
    {
        if (!is_file($filePath)) {
            return array();
        }

        $handle = fopen($filePath, 'r');
        if (!$handle) {
            return array();
        }

        $headers = array();
        $rows = array();

        while (($data = fgetcsv($handle)) !== false) {
            $clean = array();
            foreach ($data as $value) {
                $clean[] = trim((string) $value);
            }

            if (count(array_filter($clean, 'strlen')) === 0) {
                continue;
            }

            if (empty($headers)) {
                foreach ($clean as $header) {
                    $headers[] = $this->normalizeImportHeader($header);
                }
                continue;
            }

            $row = array();
            foreach ($headers as $index => $header) {
                if ($header === '') {
                    continue;
                }
                $row[$header] = isset($clean[$index]) ? $clean[$index] : '';
            }
            $rows[] = $row;

            if (count($rows) >= 100) {
                break;
            }
        }

        fclose($handle);
        return $rows;
    }

    private function readXlsxRows($filePath)
    {
        if (!is_file($filePath)) {
            return array();
        }

        $sharedXml = $this->xlsxEntryContents($filePath, 'xl/sharedStrings.xml');
        $sheetXml = $this->xlsxFirstWorksheetContents($filePath);

        if ($sheetXml === false || $sheetXml === '') {
            return array();
        }

        $sharedStrings = $this->parseXlsxSharedStrings($sharedXml);
        $headers = array();
        $rows = array();

        if (!preg_match_all('/<(?:[A-Za-z0-9_]+:)?row\b[^>]*>(.*?)<\/(?:[A-Za-z0-9_]+:)?row>/is', $sheetXml, $rowMatches)) {
            return array();
        }

        foreach ($rowMatches[1] as $rowXml) {
            $values = array();

            if (preg_match_all('/<(?:[A-Za-z0-9_]+:)?c\b([^>]*)>(.*?)<\/(?:[A-Za-z0-9_]+:)?c>/is', $rowXml, $cellMatches, PREG_SET_ORDER)) {
                foreach ($cellMatches as $cellMatch) {
                    $attrs = isset($cellMatch[1]) ? $cellMatch[1] : '';
                    $body = isset($cellMatch[2]) ? $cellMatch[2] : '';
                    $ref = $this->xmlAttribute($attrs, 'r');
                    $type = $this->xmlAttribute($attrs, 't');
                    $index = $this->columnIndexFromCellRef($ref);
                    $value = '';

                    if ($type === 's') {
                        $rawIndex = $this->firstXmlTagValue($body, 'v');
                        $key = is_numeric($rawIndex) ? (int) $rawIndex : -1;
                        $value = isset($sharedStrings[$key]) ? $sharedStrings[$key] : '';
                    } elseif ($type === 'inlineStr') {
                        $value = $this->allXmlTagText($body, 't');
                    } else {
                        $value = $this->firstXmlTagValue($body, 'v');
                    }

                    $values[$index] = trim((string) $value);
                }
            }

            if (empty($values) || count(array_filter($values, 'strlen')) === 0) {
                continue;
            }

            ksort($values);

            if (empty($headers)) {
                foreach ($values as $index => $header) {
                    $headers[$index] = $this->normalizeImportHeader($header);
                }
                continue;
            }

            $row = array();
            foreach ($headers as $index => $header) {
                if ($header === '') {
                    continue;
                }
                $row[$header] = isset($values[$index]) ? $values[$index] : '';
            }
            $rows[] = $row;

            if (count($rows) >= 100) {
                break;
            }
        }

        return $rows;
    }

    private function xlsxFirstWorksheetContents($filePath)
    {
        $sheetXml = $this->xlsxEntryContents($filePath, 'xl/worksheets/sheet1.xml');
        if ($sheetXml !== false && $sheetXml !== '') {
            return $sheetXml;
        }

        for ($i = 1; $i <= 20; $i++) {
            $sheetXml = $this->xlsxEntryContents($filePath, 'xl/worksheets/sheet' . $i . '.xml');
            if ($sheetXml !== false && $sheetXml !== '') {
                return $sheetXml;
            }
        }

        return false;
    }

    private function parseXlsxSharedStrings($sharedXml)
    {
        $strings = array();
        if ($sharedXml === false || $sharedXml === '') {
            return $strings;
        }

        if (!preg_match_all('/<(?:[A-Za-z0-9_]+:)?si\b[^>]*>(.*?)<\/(?:[A-Za-z0-9_]+:)?si>/is', $sharedXml, $matches)) {
            return $strings;
        }

        foreach ($matches[1] as $siXml) {
            $strings[] = $this->allXmlTagText($siXml, 't');
        }

        return $strings;
    }

    private function xmlAttribute($attrs, $name)
    {
        $pattern = '/\b' . preg_quote($name, '/') . '="([^"]*)"/i';
        if (preg_match($pattern, (string) $attrs, $m)) {
            return $this->xmlDecode($m[1]);
        }

        return '';
    }

    private function firstXmlTagValue($xml, $tag)
    {
        $safeTag = preg_quote($tag, '/');
        $pattern = '/<(?:[A-Za-z0-9_]+:)?' . $safeTag . '\b[^>]*>(.*?)<\/(?:[A-Za-z0-9_]+:)?' . $safeTag . '>/is';
        if (preg_match($pattern, (string) $xml, $m)) {
            return $this->xmlDecode($m[1]);
        }

        return '';
    }

    private function allXmlTagText($xml, $tag)
    {
        $safeTag = preg_quote($tag, '/');
        $pattern = '/<(?:[A-Za-z0-9_]+:)?' . $safeTag . '\b[^>]*>(.*?)<\/(?:[A-Za-z0-9_]+:)?' . $safeTag . '>/is';
        if (!preg_match_all($pattern, (string) $xml, $matches)) {
            return '';
        }

        $text = '';
        foreach ($matches[1] as $value) {
            $text .= $this->xmlDecode($value);
        }

        return $text;
    }

    private function xmlDecode($value)
    {
        return html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function xlsxEntryContents($filePath, $entryName)
    {
        if (class_exists('ZipArchive')) {
            $zip = new \ZipArchive();
            if ($zip->open($filePath) === true) {
                $contents = $zip->getFromName($entryName);
                $zip->close();
                if ($contents !== false) {
                    return $contents;
                }
            }
        }

        return $this->xlsxEntryContentsPurePhp($filePath, $entryName);
    }

    private function xlsxEntryContentsPurePhp($filePath, $entryName)
    {
        $data = @file_get_contents($filePath);
        if ($data === false || $data === '') {
            return false;
        }

        $eocd = strrpos($data, "PK\x05\x06");
        if ($eocd === false) {
            return false;
        }

        $eocdData = unpack('vdisk/vcdDisk/vdiskEntries/vtotalEntries/VcdSize/VcdOffset/vcommentLength', substr($data, $eocd + 4, 18));
        if (!$eocdData || !isset($eocdData['cdOffset']) || !isset($eocdData['totalEntries'])) {
            return false;
        }

        $offset = (int) $eocdData['cdOffset'];
        $totalEntries = (int) $eocdData['totalEntries'];

        for ($i = 0; $i < $totalEntries; $i++) {
            if (substr($data, $offset, 4) !== "PK\x01\x02") {
                return false;
            }

            $header = unpack('Vsig/vverMade/vverNeed/vflag/vmethod/vtime/vdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdiskStart/vintAttr/VextAttr/VlocalOffset', substr($data, $offset, 46));
            if (!$header) {
                return false;
            }

            $nameLen = (int) $header['nameLen'];
            $extraLen = (int) $header['extraLen'];
            $commentLen = (int) $header['commentLen'];
            $name = substr($data, $offset + 46, $nameLen);

            if ($name === $entryName) {
                $localOffset = (int) $header['localOffset'];
                if (substr($data, $localOffset, 4) !== "PK\x03\x04") {
                    return false;
                }

                $local = unpack('Vsig/vver/vflag/vmethod/vtime/vdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen', substr($data, $localOffset, 30));
                if (!$local) {
                    return false;
                }

                $dataOffset = $localOffset + 30 + (int) $local['nameLen'] + (int) $local['extraLen'];
                $compressed = substr($data, $dataOffset, (int) $header['compSize']);
                $method = (int) $header['method'];

                if ($method === 0) {
                    return $compressed;
                }

                if ($method === 8) {
                    $inflated = @gzinflate($compressed);
                    if ($inflated !== false) {
                        return $inflated;
                    }
                }

                return false;
            }

            $offset += 46 + $nameLen + $extraLen + $commentLen;
        }

        return false;
    }

    private function columnIndexFromCellRef($cellRef)
    {
        $letters = strtoupper(preg_replace('/[^A-Z]/i', '', (string) $cellRef));
        if ($letters === '') {
            return 0;
        }

        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - 64);
        }

        return $index - 1;
    }

    private function normalizeImportHeader($header)
    {
        $header = strtolower(trim((string) $header));
        $header = str_replace(array('_', '-'), ' ', $header);
        $header = preg_replace('/\s+/', ' ', $header);
        return $header;
    }

    private function firstValue(array $row, array $keys)
    {
        foreach ($keys as $key) {
            $key = $this->normalizeImportHeader($key);
            if (isset($row[$key]) && trim((string) $row[$key]) !== '') {
                return trim((string) $row[$key]);
            }
        }

        return '';
    }

    private function firstValueFromRows(array $rows, array $keys)
    {
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $value = $this->firstValue($row, $keys);
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    private function normalizeAmount($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        $value = str_replace(array(',', '₹', 'Rs.', 'Rs', 'INR'), '', $value);
        $value = preg_replace('/[^0-9.\-]/', '', $value);

        if ($value === '' || !is_numeric($value)) {
            return '';
        }

        return number_format((float) $value, 2, '.', '');
    }

    private function normalizeImportDate($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        if (is_numeric($value)) {
            $timestamp = ((int) $value - 25569) * 86400;
            if ($timestamp > 0) {
                return gmdate('Y-m-d', $timestamp);
            }
        }

        $timestamp = strtotime($value);
        if ($timestamp === false) {
            return '';
        }

        return date('Y-m-d', $timestamp);
    }

    private function detectImportType($extension)
    {
        if (in_array($extension, array('xlsx', 'xls'), true)) {
            return 'excel';
        }

        if ($extension === 'csv') {
            return 'csv';
        }

        if ($extension === 'pdf') {
            return 'pdf';
        }

        if (in_array($extension, array('jpg', 'jpeg', 'png', 'webp', 'bmp', 'tif', 'tiff', 'gif', 'heic', 'heif'), true)) {
            return 'image';
        }

        if (in_array($extension, array('doc', 'docx', 'odt', 'rtf'), true)) {
            return 'word';
        }

        return 'other';
    }

    private function getCompanyId()
    {
        return $this->resolveCompanyId();
    }

    private function getUserId()
    {
        return $this->resolveUserId();
    }

    private function resolveCompanyId(): int
    {
        $context = $this->getFinanceContext();
        $companyId = (int) ($context['company_id'] ?? 0);
        if ($companyId <= 0) {
            $companyId = (int) ($this->request->getGetPost('company_id') ?: 0);
        }
        return $companyId > 0 ? $companyId : 1;
    }

    private function resolveUserId(): int
    {
        $userId = (int) $this->getFinanceUserId();
        return $userId > 0 ? $userId : 0;
    }
}
