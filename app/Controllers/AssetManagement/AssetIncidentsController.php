<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AssetIncidentModel;
use App\Models\AssetManagement\AssetRegistryModel;

/** Dedicated Incident, Damage, Loss, Theft and Digital Security API. */
class AssetIncidentsController extends AssetManagementBaseController
{
    protected function model()
    {
        return new AssetIncidentModel();
    }

    protected function requireIncidentAccess()
    {
        return $this->requireAccess() && $this->model()->canOpenWorkspace($this->moduleUser);
    }

    public function meta()
    {
        if (!$this->requireIncidentAccess()) return $this->deniedJson();
        return $this->safe(function () { return $this->ok($this->model()->metadata($this->moduleUser)); });
    }

    public function index()
    {
        if (!$this->requireIncidentAccess()) return $this->deniedJson();
        return $this->safe(function () {
            return $this->ok($this->model()->listIncidents($this->moduleUser, array(
                'status' => $this->request->getGet('status'),
                'incident_type' => $this->request->getGet('incident_type'),
                'severity' => $this->request->getGet('severity'),
                'responsibility' => $this->request->getGet('responsibility'),
                'finance_status' => $this->request->getGet('finance_status'),
                'date_from' => $this->request->getGet('date_from'),
                'date_to' => $this->request->getGet('date_to'),
                'search' => $this->request->getGet('search'),
                'overdue' => $this->request->getGet('overdue'),
            )));
        });
    }

    public function show($id = 0)
    {
        if (!$this->requireIncidentAccess()) return $this->deniedJson();
        return $this->safe(function () use ($id) { return $this->ok($this->model()->findIncident($this->moduleUser, (int) $id)); });
    }

    public function draft($id = 0)
    {
        if (!$this->requireIncidentAccess()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            return $this->ok($this->model()->saveDraft($this->moduleUser, $this->payload(), (int) $id), 'Incident draft saved.', (int) $id > 0 ? 200 : 201);
        });
    }

    public function report($id = 0)
    {
        if (!$this->requireIncidentAccess()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            return $this->ok($this->model()->report($this->moduleUser, $this->payload(), (int) $id), 'Incident reported.', (int) $id > 0 ? 200 : 201);
        });
    }

    public function action($id = 0)
    {
        if (!$this->requireIncidentAccess()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            $payload = $this->payload();
            $action = (string) ($payload['action'] ?? '');
            return $this->ok($this->model()->action($this->moduleUser, (int) $id, $action, $payload), 'Incident workflow updated.');
        });
    }

    public function uploadDocument($id = 0)
    {
        if (!$this->requireIncidentAccess()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            $file = $this->request->getFile('file');
            if ($file && $file->isValid()) {
                $input = array('name' => $file->getClientName(), 'tmp_name' => $file->getTempName(), 'type' => $file->getClientMimeType(), 'size' => $file->getSize());
            } else {
                $input = isset($_FILES['file']) ? $_FILES['file'] : null;
                if (!$input || empty($input['tmp_name'])) throw new \InvalidArgumentException('File is required.');
            }
            $row = $this->model()->uploadDocument(
                $this->moduleUser,
                (int) $id,
                $input,
                (string) ($this->request->getPost('doc_type') ?? 'evidence'),
                (string) ($this->request->getPost('notes') ?? '')
            );
            return $this->ok($row, 'Incident document uploaded.', 201);
        });
    }

    public function downloadDocument($id = 0, $docId = 0)
    {
        if (!$this->requireIncidentAccess()) return $this->deniedJson();
        try {
            $case = $this->model()->findIncident($this->moduleUser, (int) $id);
            $doc = (new AssetRegistryModel())->findAssetDocument((int) ($this->moduleUser['brand_id'] ?? 0), (int) $docId);
            if (!$doc || (int) ($doc['ops_ticket_id'] ?? 0) !== (int) $case['id']) return $this->fail('Document not found.', 404);
            $absolute = \App\Libraries\AssetManagement\AmsFileStorage::absolutePath((string) ($doc['relative_path'] ?? ''));
            if (!$absolute) return $this->fail('File missing on disk.', 404);
            return $this->response->download($absolute, null)->setFileName((string) ($doc['file_name'] ?? 'document'));
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage(), 403);
        }
    }
}
