<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\UserPreferenceModel;

/**
 * Current-employee preferences. Does not write cs_settings or factor_db2.
 * PHP 7.4.33 compatible.
 */
class PersonalSettingsService
{
    /** @var UserPreferenceModel */
    protected $model;

    /** @var array<int, array> */
    protected static $cache = array();

    /** @var array<int, array> */
    protected static $effectiveCache = array();

    public function __construct()
    {
        $this->model = new UserPreferenceModel();
    }

    public function isReady()
    {
        return $this->model->isReady();
    }

    public function defaults()
    {
        return array(
            'profile.display_name' => '',
            'profile.signature' => '',
            'profile.avatar' => '',
            // custom = CS upload, default = initials, factor = Factor account photo (read-only).
            'profile.avatar_mode' => '',
            'appearance.theme' => 'system',
            'appearance.style' => 'modern',
            'appearance.accent' => 'violet',
            'appearance.edge' => 'softened',
            'appearance.widget' => 'elevated',
            'appearance.density' => '',
            'appearance.sidebar' => '',
            'appearance.shadow' => 'soft',
            'appearance.icons' => 'outline',
            'work.landing' => '',
            'work.rows' => '',
            'work.remember_filters' => '0',
            'work.remember_sort' => '0',
            'work.conversation_order' => 'oldest',
            'work.ticket_tab' => '',
            'work.ticket_view' => '',
            'work.shortcuts' => '0',
            'work.columns' => array(),
            'locale.reduced_motion' => ''
        );
    }

    public function all($personId)
    {
        $personId = (int) $personId;
        if (isset(self::$cache[$personId])) {
            return self::$cache[$personId];
        }

        $values = $this->defaults();
        if ($this->isReady()) {
            $stored = $this->model->allForPerson($personId);
            foreach ($values as $key => $default) {
                if (array_key_exists($key, $stored) && $stored[$key] !== null) {
                    $values[$key] = $stored[$key];
                }
            }
        }

        self::$cache[$personId] = $values;

        return $values;
    }

    /**
     * Personal value, then workspace UI default, then application default.
     * Loaded once per person for the request.
     */
    public function effective($personId)
    {
        $personId = (int) $personId;
        if (isset(self::$effectiveCache[$personId])) {
            return self::$effectiveCache[$personId];
        }

        $values = $this->all($personId);
        try {
            $settings = new SettingsService();
            if ($values['appearance.density'] === '' || $values['appearance.density'] === null) {
                $values['appearance.density'] = (string) $settings->get('ui', 'default_density', 'comfortable');
            }
            if ($values['appearance.sidebar'] === '' || $values['appearance.sidebar'] === null) {
                $values['appearance.sidebar'] = (string) $settings->get('ui', 'default_sidebar', 'expanded');
            }
        } catch (\Throwable $e) {
            if ($values['appearance.density'] === '') {
                $values['appearance.density'] = 'comfortable';
            }
            if ($values['appearance.sidebar'] === '') {
                $values['appearance.sidebar'] = 'expanded';
            }
        }

        self::$effectiveCache[$personId] = $values;

        return $values;
    }

    public function save($personId, $key, $value)
    {
        if (!$this->isReady()) {
            throw new \RuntimeException('Personal preference storage is not installed.');
        }
        if (!array_key_exists($key, $this->defaults())) {
            throw new \InvalidArgumentException('Unknown preference.');
        }
        $this->model->put((int) $personId, $key, $value);
        unset(self::$cache[(int) $personId], self::$effectiveCache[(int) $personId]);
    }

    public function remove($personId, $key)
    {
        if ($this->isReady()) {
            $this->model->remove((int) $personId, $key);
            unset(self::$cache[(int) $personId], self::$effectiveCache[(int) $personId]);
        }
    }

    public function avatarDirectory($factorUserId)
    {
        $factorUserId = preg_replace('/[^0-9A-Za-z_-]/', '', (string) $factorUserId);
        if ($factorUserId === '') {
            throw new \InvalidArgumentException('A user id is required before a profile photo can be stored.');
        }

        $relative = 'files/users/' . $factorUserId . '/customer-support/other';
        $absolute = rtrim(FCPATH, '\\/') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (!is_dir($absolute) && !mkdir($absolute, 0755, true) && !is_dir($absolute)) {
            throw new \RuntimeException('The profile photo folder could not be created.');
        }

        return array('relative' => $relative, 'absolute' => $absolute);
    }

    public function storeAvatar($personId, $factorUserId, array $file)
    {
        $tmp = isset($file['tmp_name']) ? (string) $file['tmp_name'] : '';
        if ($tmp === '' || (!is_uploaded_file($tmp) && !is_file($tmp))) {
            throw new \InvalidArgumentException('Choose an image to upload.');
        }
        if (!empty($file['error'])) {
            throw new \InvalidArgumentException('The image could not be uploaded.');
        }
        if ((int) $file['size'] > 2 * 1024 * 1024) {
            throw new \InvalidArgumentException('Profile photos must be 2 MB or smaller.');
        }

        $mime = '';
        if (class_exists('finfo')) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = (string) $finfo->file($tmp);
        }
        $map = array(
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        );
        if (!isset($map[$mime]) || @getimagesize($tmp) === false) {
            throw new \InvalidArgumentException('Use a JPEG, PNG, or WEBP image.');
        }

        $dir = $this->avatarDirectory($factorUserId);
        $name = bin2hex(random_bytes(16)) . '.' . $map[$mime];
        $destination = $dir['absolute'] . DIRECTORY_SEPARATOR . $name;
        $moved = is_uploaded_file($tmp)
            ? move_uploaded_file($tmp, $destination)
            : (@rename($tmp, $destination) || @copy($tmp, $destination));
        if (!$moved || !is_file($destination)) {
            throw new \RuntimeException('The profile photo could not be saved.');
        }

        $relative = $dir['relative'] . '/' . $name;
        $previous = (string) $this->all($personId)['profile.avatar'];
        $this->save($personId, 'profile.avatar', $relative);
        $this->save($personId, 'profile.avatar_mode', 'custom');
        $this->deleteOwnedAvatar($factorUserId, $previous, $relative);

        return $relative;
    }

    public function clearAvatar($personId, $factorUserId)
    {
        $previous = (string) $this->all($personId)['profile.avatar'];
        $this->save($personId, 'profile.avatar', '');
        $this->save($personId, 'profile.avatar_mode', 'default');
        $this->deleteOwnedAvatar($factorUserId, $previous, '');
    }

    /**
     * Resolve which avatar the CS UI should show for this person.
     * Never mutates Factor account photos.
     *
     * @param int $personId
     * @param string $factorUserId
     * @param string $factorImage Raw Factor login_user->image value (optional)
     * @return array{mode:string,url:string,source:string,cache_key:string}
     */
    public function resolveAvatarDisplay($personId, $factorUserId = '', $factorImage = '')
    {
        $prefs = $this->all((int) $personId);
        $custom = isset($prefs['profile.avatar']) ? trim((string) $prefs['profile.avatar']) : '';
        $mode = isset($prefs['profile.avatar_mode']) ? trim((string) $prefs['profile.avatar_mode']) : '';
        if ($mode === '' || !in_array($mode, array('custom', 'default', 'factor'), true)) {
            $mode = $custom !== '' ? 'custom' : 'factor';
        }

        if ($mode === 'default') {
            return array(
                'mode' => 'default',
                'url' => '',
                'source' => 'initials',
                'cache_key' => 'default'
            );
        }

        if ($mode === 'custom' && $custom !== '') {
            $path = $this->ownedAvatarPath((string) $factorUserId, $custom);
            if ($path !== '') {
                $version = (string) @filemtime($path);
                if ($version === '' || $version === '0') {
                    $version = substr(sha1($custom), 0, 8);
                }

                return array(
                    'mode' => 'custom',
                    'url' => site_url('customer-support/settings/avatar') . '?v=' . rawurlencode($version),
                    'source' => 'cs',
                    'cache_key' => $version
                );
            }
        }

        $factorImage = (string) $factorImage;
        if ($mode === 'factor' && $factorImage !== '' && function_exists('get_avatar')) {
            try {
                $url = (string) get_avatar($factorImage);
                if ($url !== '') {
                    return array(
                        'mode' => 'factor',
                        'url' => $url,
                        'source' => 'factor',
                        'cache_key' => 'factor'
                    );
                }
            } catch (\Throwable $e) {
                // Fall through to initials; Factor photo is optional for CS chrome.
            }
        }

        return array(
            'mode' => $mode === 'custom' ? 'default' : $mode,
            'url' => '',
            'source' => 'initials',
            'cache_key' => 'initials'
        );
    }

    public function ownedAvatarPath($factorUserId, $relative)
    {
        $relative = str_replace('\\', '/', (string) $relative);
        $factorUserId = preg_replace('/[^0-9A-Za-z_-]/', '', (string) $factorUserId);
        $prefix = 'files/users/' . $factorUserId . '/customer-support/other/';
        if ($factorUserId === '' || strpos($relative, $prefix) !== 0 || strpos($relative, '..') !== false) {
            return '';
        }

        $absolute = rtrim(FCPATH, '\\/') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $root = realpath(rtrim(FCPATH, '\\/') . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . 'users' . DIRECTORY_SEPARATOR . $factorUserId . DIRECTORY_SEPARATOR . 'customer-support' . DIRECTORY_SEPARATOR . 'other');
        $file = realpath($absolute);
        if ($root === false || $file === false || strpos($file, $root) !== 0 || !is_file($file)) {
            return '';
        }

        return $file;
    }

    protected function deleteOwnedAvatar($factorUserId, $relative, $keep)
    {
        if ($relative === '' || $relative === $keep) {
            return;
        }
        $path = $this->ownedAvatarPath($factorUserId, $relative);
        if ($path !== '') {
            @unlink($path);
        }
    }
}
