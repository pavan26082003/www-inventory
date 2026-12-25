<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AssetAuditModel;

class AssetAuditsController extends AssetManagementBaseController
{
    protected function canManage()
    {
        return $this->requireAccess()
            && !$this->isStaff()
            && $this->requireRoles(array('owner', 'admin', 'manager'));
    }

    public function index()
    {
        if (!$this->canManage()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $filters = array(
                'search' => $this->request->getGet('search'),
                'source' => $this->request->getGet('source'),
                'risk' => $this->request->getGet('risk'),
                'actor' => $this->request->getGet('actor'),
                'asset_id' => $this->request->getGet('asset_id'),
                'date_from' => $this->request->getGet('date_from'),
                'date_to' => $this->request->getGet('date_to'),
                'audit_search' => $this->request->getGet('audit_search'),
                'audit_status' => $this->request->getGet('audit_status'),
                'limit' => $this->request->getGet('limit'),
            );
            return $this->ok((new AssetAuditModel())->dashboard($this->moduleUser, $filters));
        });
    }

    public function log($id = 0)
    {
        if (!$this->canManage()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            return $this->ok((new AssetAuditModel())->findLog((int) ($this->moduleUser['brand_id'] ?? 0), (int) $id));
        });
    }

    public function showAudit($id = 0)
    {
        if (!$this->canManage()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            return $this->ok((new AssetAuditModel())->findAudit((int) ($this->moduleUser['brand_id'] ?? 0), (int) $id));
        });
    }

    public function createAudit()
    {
        if (!$this->canManage()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $row = (new AssetAuditModel())->createAudit($this->moduleUser, $this->payload());
            return $this->ok($row, 'Verification audit scheduled.', 201);
        });
    }

    public function action($id = 0)
    {
        if (!$this->canManage()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $payload = $this->payload();
            $row = (new AssetAuditModel())->applyAction($this->moduleUser, (int) $id, $payload['action'] ?? '', $payload);
            return $this->ok($row, 'Audit workflow updated.');
        });
    }
    public function verifyItem($auditId = 0, $itemId = 0)
    {
        if (!$this->canManage()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($auditId, $itemId) {
            $row = (new AssetAuditModel())->verifyItem(
                $this->moduleUser,
                (int) $auditId,
                (int) $itemId,
                $this->payload()
            );
            return $this->ok($row, 'Asset verification saved.');
        });
    }

}
