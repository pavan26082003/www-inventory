<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AssetDisposalModel;
use App\Models\AssetManagement\AssetRegistryModel;

/** Dedicated physical + digital Asset Disposal API. */
class AssetDisposalsController extends AssetManagementBaseController
{
    protected function model()
    {
        return new AssetDisposalModel();
    }

    protected function requireDisposalAccess()
    {
        return $this->requireAccess() && $this->model()->canOpenWorkspace($this->moduleUser);
    }

    protected function requireDisposalAdmin()
    {
        return $this->requireAccess() && $this->model()->canApprove($this->moduleUser);
    }

    public function meta()
    {
        if (!$this->requireDisposalAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            return $this->ok($this->model()->metadata($this->moduleUser));
        });
    }

    public function index()
    {
        if (!$this->requireDisposalAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            return $this->ok($this->model()->listCases($this->moduleUser, array(
                'status' => $this->request->getGet('status'),
                'asset_nature' => $this->request->getGet('asset_nature'),
                'method' => $this->request->getGet('method'),
                'search' => $this->request->getGet('search'),
                'date_from' => $this->request->getGet('date_from'),
                'date_to' => $this->request->getGet('date_to'),
            )));
        });
    }

    public function show($id = 0)
    {
        if (!$this->requireDisposalAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            return $this->ok($this->model()->findCase($this->moduleUser, (int) $id));
        });
    }

    public function draft($id = 0)
    {
        if (!$this->requireDisposalAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $row = $this->model()->saveDraft($this->moduleUser, $this->payload(), (int) $id);
            return $this->ok($row, 'Disposal draft saved.', (int) $id > 0 ? 200 : 201);
        });
    }

    public function create()
    {
        if (!$this->requireDisposalAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $row = $this->model()->createSubmitted($this->moduleUser, $this->payload());
            return $this->ok($row, 'Disposal request submitted.', 201);
        });
    }

    public function submit($id = 0)
    {
        if (!$this->requireDisposalAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            return $this->ok($this->model()->submit($this->moduleUser, (int) $id, $this->payload()), 'Disposal request submitted.');
        });
    }

    public function startReview($id = 0)
    {
        if (!$this->requireDisposalAdmin()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            return $this->ok($this->model()->startReview($this->moduleUser, (int) $id, $this->payload()), 'Disposal is under review.');
        });
    }

    public function approve($id = 0)
    {
        if (!$this->requireDisposalAdmin()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            return $this->ok($this->model()->approve($this->moduleUser, (int) $id, $this->payload()), 'Disposal approved.');
        });
    }

    public function reject($id = 0)
    {
        if (!$this->requireDisposalAdmin()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            return $this->ok($this->model()->reject($this->moduleUser, (int) $id, $this->payload()), 'Disposal rejected.');
        });
    }

    public function cancel($id = 0)
    {
        if (!$this->requireDisposalAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            return $this->ok($this->model()->cancel($this->moduleUser, (int) $id, $this->payload()), 'Disposal cancelled.');
        });
    }

    public function execute($id = 0)
    {
        if (!$this->requireDisposalAdmin()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            return $this->ok($this->model()->execute($this->moduleUser, (int) $id, $this->payload()), 'Disposal execution recorded.');
        });
    }

    public function sendFinance($id = 0)
    {
        if (!$this->requireDisposalAdmin()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            return $this->ok($this->model()->sendToFinance($this->moduleUser, (int) $id, $this->payload()), 'Disposal sent to Finance (shared ERP request).');
        });
    }

    public function syncFinance($id = 0)
    {
        if (!$this->requireDisposalAdmin()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            return $this->ok($this->model()->syncFinance($this->moduleUser, (int) $id), 'Finance status refreshed.');
        });
    }

    public function confirmFinance($id = 0)
    {
        if (!$this->requireDisposalAdmin()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            return $this->ok(
                $this->model()->confirmFinance($this->moduleUser, (int) $id, $this->payload()),
                'Finance handoff confirmed in Asset Management.'
            );
        });
    }

    public function complete($id = 0)
    {
        if (!$this->requireDisposalAdmin()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            return $this->ok($this->model()->complete($this->moduleUser, (int) $id, $this->payload()), 'Asset disposal completed.');
        });
    }

    public function uploadDocument($id = 0)
    {
        if (!$this->requireDisposalAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $file = $this->request->getFile('file');
            if ($file && $file->isValid()) {
                $fileArr = array(
                    'name' => $file->getClientName(),
                    'tmp_name' => $file->getTempName(),
                    'type' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                );
            } else {
                $raw = isset($_FILES['file']) ? $_FILES['file'] : null;
                if (!$raw || empty($raw['tmp_name'])) {
                    throw new \InvalidArgumentException('File is required.');
                }
                $fileArr = $raw;
            }
            $docType = (string) ($this->request->getPost('doc_type') ?? 'other');
            $notes = (string) ($this->request->getPost('notes') ?? '');
            $row = $this->model()->uploadDocument($this->moduleUser, (int) $id, $fileArr, $docType, $notes);
            return $this->ok($row, 'Disposal document uploaded.', 201);
        });
    }

    public function downloadDocument($id = 0, $docId = 0)
    {
        if (!$this->requireDisposalAccess()) {
            return $this->deniedJson();
        }
        try {
            $case = $this->model()->findCase($this->moduleUser, (int) $id);
            $doc = (new AssetRegistryModel())->findAssetDocument((int) ($this->moduleUser['brand_id'] ?? 0), (int) $docId);
            if (!$doc || (int) ($doc['ops_ticket_id'] ?? 0) !== (int) $case['id']) {
                return $this->fail('Document not found.', 404);
            }
            $abs = \App\Libraries\AssetManagement\AmsFileStorage::absolutePath((string) ($doc['relative_path'] ?? ''));
            if (!$abs) {
                return $this->fail('File missing on disk.', 404);
            }
            return $this->response->download($abs, null)->setFileName((string) ($doc['file_name'] ?? 'document'));
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage(), 403);
        }
    }
}
