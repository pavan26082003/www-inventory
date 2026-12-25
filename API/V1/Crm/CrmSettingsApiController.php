<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Models\Crm\CrmSettingsModel;

class CrmSettingsApiController extends CrmBaseController
{
    public function show($section = 'general')
    {
        try {
            $section = preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $section)) ?: 'general';
            $data = (new CrmSettingsModel())->getSection($this->getSalesContext(), $section);
            return $this->crmJsonSuccess(array('section' => $section, 'settings' => $data));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function save($section = 'general')
    {
        try {
            $section = preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $section)) ?: 'general';
            $payload = $this->crmPayload();
            $settings = isset($payload['settings']) && is_array($payload['settings']) ? $payload['settings'] : $payload;
            (new CrmSettingsModel())->saveSection($this->getSalesContext(), $section, $settings);
            return $this->crmJsonSuccess(array('section' => $section, 'settings' => $settings), 'Settings saved.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
