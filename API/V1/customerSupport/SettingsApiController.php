<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\PersonalSettingsService;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class SettingsApiController extends SettingsController
{

    public function save($section)
    {
        $legacy = $this->legacySectionRedirect($section);
        if ($legacy !== '') {
            if ($this->wantsJson()) {
                return $this->response->setJSON(array(
                    'ok' => true,
                    'redirect' => $legacy
                ));
            }

            return redirect()->to($legacy);
        }

        $section = $this->normalizeSection($section);
        if (strtolower($this->request->getMethod()) !== 'post') {
            if ($this->wantsJson()) {
                return $this->response->setStatusCode(405)->setJSON(array(
                    'ok' => false,
                    'message' => 'Settings must be saved with POST.'
                ));
            }

            return redirect()->to(site_url('customer-support/settings/' . $section));
        }

        try {
            $person = $this->requireInternalPerson();
            if (!$this->canSeeSection($section)) {
                throw new \RuntimeException('Access denied.');
            }
            if ($this->isWorkspace($section)) {
                $this->saveWorkspace($section, $person);
            } else {
                $this->savePersonal($section, $person);
            }
        } catch (\Throwable $e) {
            if ($this->wantsJson()) {
                $status = ($e->getMessage() === 'Access denied.') ? 403 : 422;

                return $this->response->setStatusCode($status)->setJSON(array(
                    'ok' => false,
                    'message' => $e->getMessage() !== '' ? $e->getMessage() : 'Settings could not be saved.',
                    'csrfHash' => csrf_hash()
                ));
            }

            return redirect()->to(site_url('customer-support/settings/' . $section))
                ->with('customer_support_error', $e->getMessage());
        }

        if ($this->wantsJson()) {
            return $this->response->setJSON(array(
                'ok' => true,
                'section' => $section,
                'message' => 'Settings saved.',
                'csrfHash' => csrf_hash()
            ));
        }

        return redirect()->to(site_url('customer-support/settings/' . $section))
            ->with('customer_support_success', 'Settings saved.');
    }

    /**
     * @return bool
     */
    protected function wantsJson()
    {
        $requested = strtolower((string) $this->request->getHeaderLine('X-Requested-With'));
        if ($requested === 'xmlhttprequest') {
            return true;
        }
        $accept = strtolower((string) $this->request->getHeaderLine('Accept'));

        return strpos($accept, 'application/json') !== false;
    }

    public function uploadAvatar()
    {
        try {
            $person = $this->requireInternalPerson();
        } catch (\Throwable $e) {
            return $this->avatarActionError($e->getMessage() !== '' ? $e->getMessage() : 'Access denied.', 403);
        }

        try {
            $file = $this->request->getFile('avatar');
            $payload = array(
                'tmp_name' => $file ? $file->getTempName() : '',
                'size' => $file ? (int) $file->getSize() : 0,
                'error' => $file ? $file->getError() : UPLOAD_ERR_NO_FILE
            );
            $service = new PersonalSettingsService();
            $relative = $service->storeAvatar(
                (int) $person['id'],
                isset($person['factor_user_id']) ? (string) $person['factor_user_id'] : '',
                $payload
            );
            $display = $service->resolveAvatarDisplay(
                (int) $person['id'],
                isset($person['factor_user_id']) ? (string) $person['factor_user_id'] : '',
                $this->factorImageValue()
            );
        } catch (\Throwable $e) {
            return $this->avatarActionError(
                $e->getMessage() !== '' ? $e->getMessage() : 'The profile photo could not be uploaded.',
                422
            );
        }

        if ($this->wantsJson()) {
            return $this->response->setJSON(array(
                'ok' => true,
                'message' => 'Profile photo updated.',
                'avatar' => array(
                    'mode' => isset($display['mode']) ? $display['mode'] : 'custom',
                    'url' => isset($display['url']) ? $display['url'] : '',
                    'source' => isset($display['source']) ? $display['source'] : 'cs',
                    'path' => $relative
                ),
                'csrfHash' => csrf_hash()
            ));
        }

        return redirect()->to(site_url('customer-support/settings/profile'))
            ->with('customer_support_success', 'Profile photo updated.');
    }

    public function removeAvatar()
    {
        try {
            $person = $this->requireInternalPerson();
        } catch (\Throwable $e) {
            return $this->avatarActionError($e->getMessage() !== '' ? $e->getMessage() : 'Access denied.', 403);
        }

        try {
            $service = new PersonalSettingsService();
            $service->clearAvatar(
                (int) $person['id'],
                isset($person['factor_user_id']) ? (string) $person['factor_user_id'] : ''
            );
            $display = $service->resolveAvatarDisplay(
                (int) $person['id'],
                isset($person['factor_user_id']) ? (string) $person['factor_user_id'] : '',
                $this->factorImageValue()
            );
        } catch (\Throwable $e) {
            return $this->avatarActionError(
                $e->getMessage() !== '' ? $e->getMessage() : 'The profile photo could not be removed.',
                422
            );
        }

        if ($this->wantsJson()) {
            return $this->response->setJSON(array(
                'ok' => true,
                'message' => 'Profile photo removed.',
                'avatar' => array(
                    'mode' => isset($display['mode']) ? $display['mode'] : 'default',
                    'url' => '',
                    'source' => 'initials'
                ),
                'csrfHash' => csrf_hash()
            ));
        }

        return redirect()->to(site_url('customer-support/settings/profile'))
            ->with('customer_support_success', 'Profile photo removed.');
    }

    /**
     * @param string $message
     * @param int $status
     * @return mixed
     */
    protected function avatarActionError($message, $status = 422)
    {
        if ($this->wantsJson()) {
            return $this->response->setStatusCode((int) $status)->setJSON(array(
                'ok' => false,
                'message' => (string) $message,
                'csrfHash' => csrf_hash()
            ));
        }

        return redirect()->to(site_url('customer-support/settings/profile'))
            ->with('customer_support_error', (string) $message);
    }

    /**
     * Factor account image blob/path for read-only display. Never written by CS.
     *
     * @return string
     */
    protected function factorImageValue()
    {
        if (isset($this->login_user) && isset($this->login_user->image)) {
            return (string) $this->login_user->image;
        }

        return '';
    }

    public function savePreference()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->response->setStatusCode(405)->setJSON(array(
                'ok' => false,
                'message' => 'Preference changes must be saved with POST.'
            ));
        }

        try {
            $person = $this->requireInternalPerson();
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'ok' => false,
                'message' => $e->getMessage() !== '' ? $e->getMessage() : 'Access denied.'
            ));
        }

        $key = trim((string) $this->request->getPost('key'));
        $raw = $this->request->getPost('value');
        $allowed = array(
            'appearance.theme' => array('system', 'light', 'dark'),
            'appearance.style' => array('modern', 'classic', 'glass', 'contrast'),
            'appearance.accent' => array('violet', 'purple', 'indigo', 'pink', 'red', 'orange', 'green', 'teal', 'slate', 'blue', ''),
            'appearance.edge' => array('sharp', 'softened', 'rounded'),
            'appearance.widget' => array('flat', 'elevated', 'glass'),
            'appearance.density' => array('', 'comfortable', 'compact', 'spacious'),
            'appearance.sidebar' => array('', 'expanded', 'compact', 'auto'),
            'appearance.shadow' => array('none', 'soft', 'medium'),
            'appearance.icons' => array('outline', 'duotone', 'filled'),
            'locale.reduced_motion' => array('0', '1')
        );
        if (!isset($allowed[$key]) || !in_array((string) $raw, $allowed[$key], true)) {
            return $this->response->setStatusCode(422)->setJSON(array(
                'ok' => false,
                'message' => 'That preference value is not valid.'
            ));
        }

        try {
            (new PersonalSettingsService())->save((int) $person['id'], $key, (string) $raw);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(array(
                'ok' => false,
                'message' => $e->getMessage() !== '' ? $e->getMessage() : 'The preference could not be saved.'
            ));
        }

        return $this->response->setJSON(array(
            'ok' => true,
            'key' => $key,
            'value' => (string) $raw,
            'csrfHash' => csrf_hash()
        ));
    }

    public function avatar()
    {
        $person = $this->requireInternalPerson();
        $service = new PersonalSettingsService();
        $prefs = $service->all((int) $person['id']);
        $mode = isset($prefs['profile.avatar_mode']) ? (string) $prefs['profile.avatar_mode'] : '';
        if ($mode === 'default') {
            return $this->response->setStatusCode(404);
        }
        if ($mode === '' && empty($prefs['profile.avatar'])) {
            return $this->response->setStatusCode(404);
        }
        if ($mode !== '' && $mode !== 'custom' && empty($prefs['profile.avatar'])) {
            return $this->response->setStatusCode(404);
        }

        $path = $service->ownedAvatarPath(
            isset($person['factor_user_id']) ? (string) $person['factor_user_id'] : '',
            isset($prefs['profile.avatar']) ? (string) $prefs['profile.avatar'] : ''
        );
        if ($path === '') {
            return $this->response->setStatusCode(404);
        }

        $mime = 'application/octet-stream';
        if (class_exists('finfo')) {
            $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        }

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody(file_get_contents($path));
    }
}
