<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AmsBrandingSettingsModel;
use App\Models\AssetManagement\AmsEmailSettingsModel;
use App\Models\AssetManagement\AmsIntegrationOutbox;
use App\Models\AssetManagement\AmsModuleCapabilities;
use App\Models\AssetManagement\AmsNotificationModel;

class AmsSettingsController extends AssetManagementBaseController
{
    public function integrationOutbox()
    {
        if (!$this->requireAccess() || !$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $brandId = (int) ($this->moduleUser['brand_id'] ?? 0);
            return $this->ok(array(
                'rows' => (new AmsIntegrationOutbox())->listForBrand($brandId, 100),
            ));
        });
    }

    public function retryIntegration($id = 0)
    {
        if (!$this->requireAccess() || !$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $brandId = (int) ($this->moduleUser['brand_id'] ?? 0);
            $synced = (new AmsIntegrationOutbox())->retry($brandId, (int) $id);
            return $this->ok(array('synced' => $synced), $synced
                ? 'Asset Master synchronization completed.'
                : 'Synchronization remains queued for retry.');
        });
    }

    public function integrationHealth()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $brandId = (int) ($this->moduleUser['brand_id'] ?? 0);
            $branchId = (int) ($this->moduleUser['branch_id'] ?? 0);
            return $this->ok(AmsModuleCapabilities::integrationHealth($brandId, $branchId));
        });
    }

    protected function canManageEmail()
    {
        return $this->requireAccess() && $this->isAdministrator();
    }

    protected function canManageBranding()
    {
        return $this->requireAccess() && $this->isAdministrator();
    }


    public function notifications()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            return $this->ok((new AmsNotificationModel())->getPreferences($this->moduleUser));
        });
    }

    public function saveNotifications()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $row = (new AmsNotificationModel())->savePreferences($this->moduleUser, $this->payload());
            return $this->ok($row, 'Notification preferences saved.');
        });
    }

    public function email()
    {
        if (!$this->canManageEmail()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $brandId = (int) ($this->moduleUser['brand_id'] ?? 0);
            $row = (new AmsEmailSettingsModel())->getForBrand($brandId);
            return $this->ok($row);
        });
    }

    public function saveEmail()
    {
        if (!$this->canManageEmail()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $brandId = (int) ($this->moduleUser['brand_id'] ?? 0);
            $row = (new AmsEmailSettingsModel())->saveForBrand($brandId, $this->moduleUser, $this->payload());
            return $this->ok($row, 'Email settings saved.');
        });
    }

    public function testEmail()
    {
        if (!$this->canManageEmail()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $brandId = (int) ($this->moduleUser['brand_id'] ?? 0);
            $payload = $this->payload();
            $to = (string) ($payload['test_email_to'] ?? '');
            $result = (new AmsEmailSettingsModel())->sendTest($brandId, $this->moduleUser, $to, $payload);
            return $this->ok($result, $result['message'] ?? 'Test email sent.');
        });
    }

    public function branding()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $brandId = (int) ($this->moduleUser['brand_id'] ?? 0);
            $fallback = trim((string) ($this->moduleUser['brand_name'] ?? ''));
            $row = (new AmsBrandingSettingsModel())->getForBrand($brandId, $fallback);
            return $this->ok($row);
        });
    }

    public function saveBranding()
    {
        if (!$this->canManageBranding()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $brandId = (int) ($this->moduleUser['brand_id'] ?? 0);
            $payload = $this->payload();
            if (empty($payload['company_name']) && $this->request->getPost('company_name') !== null) {
                $payload['company_name'] = $this->request->getPost('company_name');
            }
            if (!isset($payload['remove_logo']) && $this->request->getPost('remove_logo') !== null) {
                $payload['remove_logo'] = $this->request->getPost('remove_logo');
            }

            $file = $this->request->getFile('logo');
            if (!$file || !$file->isValid() || $file->hasMoved()) {
                $file = isset($_FILES['logo']) ? $_FILES['logo'] : null;
            }

            $row = (new AmsBrandingSettingsModel())->saveForBrand($brandId, $this->moduleUser, $payload, $file);
            return $this->ok($row, 'Branding settings saved.');
        });
    }
}
