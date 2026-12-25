<?php

namespace Api\V1\APIGuide;

defined('SYSTEMPATH') || exit('No direct script access allowed');

use App\Controllers\APIGuide\APIGuideBaseController;
use App\Models\APIGuide\APIGuideUserPreferenceModel;
use App\Services\APIGuide\APIGuideThemeColor;

/**
 * Signed-in API Guide display preferences.
 * PHP 7.4.33 compatible.
 */
class PreferencesApiController extends APIGuideBaseController
{
    public function saveThemeColor()
    {
        $context = $this->getAPIGuideContext();
        if (empty($context['authenticated']) || empty($context['can_access_api_guide'])) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'ok' => false,
                'message' => 'Your E-Factor account is not authorized to access the API Guide.',
            ));
        }

        $userId = (int) ($context['api_guide_user_id'] ?? 0);
        if ($userId <= 0) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'ok' => false,
                'message' => 'API Guide user not found.',
            ));
        }

        $posted = trim((string) $this->request->getPost('theme_color'));
        $reset = (string) $this->request->getPost('reset') === '1' || $posted === '';
        $preferences = new APIGuideUserPreferenceModel();

        if ($reset) {
            if (!$preferences->deleteValue($userId, APIGuideThemeColor::PREFERENCE_KEY)) {
                return $this->response->setStatusCode(500)->setJSON(array(
                    'ok' => false,
                    'message' => 'Unable to reset theme color.',
                ));
            }

            return $this->response->setJSON(array(
                'ok' => true,
                'theme_color' => '',
                'tokens' => array(),
                'csrf_hash' => function_exists('csrf_hash') ? csrf_hash() : '',
            ));
        }

        $color = APIGuideThemeColor::normalize($posted);
        if ($color === '') {
            return $this->response->setStatusCode(422)->setJSON(array(
                'ok' => false,
                'message' => 'Choose a hex color such as #706fd3.',
            ));
        }

        if (!$preferences->setValue($userId, APIGuideThemeColor::PREFERENCE_KEY, $color)) {
            return $this->response->setStatusCode(500)->setJSON(array(
                'ok' => false,
                'message' => 'Unable to save theme color.',
            ));
        }

        return $this->response->setJSON(array(
            'ok' => true,
            'theme_color' => $color,
            'tokens' => APIGuideThemeColor::tokens($color),
            'csrf_hash' => function_exists('csrf_hash') ? csrf_hash() : '',
        ));
    }
}
