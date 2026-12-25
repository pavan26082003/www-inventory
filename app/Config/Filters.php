<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\Honeypot;

class Filters extends BaseConfig
{
    /**
     * Configures aliases for Filter classes to
     * make reading things nicer and simpler.
     *
     * @var array
     */
    public $aliases = [
        'csrf'     => CSRF::class,
        'toolbar'  => DebugToolbar::class,
        'honeypot' => Honeypot::class,
        'mobilepush' => \App\Filters\MobilePushRequestFilter::class,
        'gridwebsso' => \App\Filters\GridWebSsoFilter::class,
        'gridsync' => \App\Filters\GridIdentitySyncFilter::class,
    ];

    /**
     * List of filter aliases that are always
     * applied before and after every request.
     *
     * @var array
     */
public $globals = [
    'before' => [
        // 'honeypot',
        'csrf' => [
            'except' => [
                'items/specificationsapi',
                'items/test',
                'items/*',

                // External HRMS attendance endpoints use independent Bearer authentication.
                'api/v1/hrms/attendance/employees/*/register',
                'api/v1/hrms/attendance/employees/*/face',
                'api/v1/hrms/attendance/punches/bulk',
                'api/v1/hrms/attendance/punches/process',

                // TEMPORARY DEBUG TEST
                'finance/*',
                'dms/*',
                'hrms/*',
                'procurement/*',
                'asset-management/*',
                'inventory/*',
                'grid',
                'grid/*',
                'grid-chat',
                'grid-chat/*',
                'api/register_device_token',
                'grid-chat/api/push/native-token',
                'grid_chat/api/push/native-token',
                'api/call_action',
                'api/call/decline',
                'grid-chat/api/call/decline',
                'grid_chat/api/call/decline',
                'grid-chat/api/call/notify',
                'grid_chat/api/call/notify',
                'sd-signup/otp',
                'sd-signup/verify',
                'sd-signup/complete',
                'sd-signup/register',
                'sd-signup/verify-remote',
                'sd-signup/login-remote',
                'sd-signup/session',
                'app-home-page/api',
                'app-home-page/api/*',
                'app-web-entry/open',
                'api/track',
                'api/track/*',

                // Stateless API-key Factor routes. Browser session routes stay protected.
                'api/v1/factor/grid',
                'api/v1/factor/identity',
                'api/v1/factor/identity/lookup',
                'api/v1/factor/identity/candidates',
                'api/v1/factor/identity/labels',
                'api/v1/factor/membership',
                'api/v1/factor/membership/check',
                'api/v1/factor/membership/list',
                'api/v1/factor/membership/branches',
                'api/v1/factor/membership/authorize',
                'api/v1/factor/module-access',
                'api/v1/factor/module-access/check',
                'api/v1/factor/module-access/list',
                'api/v1/factor/employee-directory',
                'api/v1/factor/ownership/check',
                'api/v1/factor/bank',
                'api/v1/factor/bank/get',
                'api/v1/factor/bank/destination/current',
                'api/v1/factor/documents',
                'api/v1/factor/documents/types',
                'api/v1/factor/statutory',
                'api/v1/factor/statutory/get',
                'api/v1/factor/brand-profile',
                'api/v1/factor/module-access/grant',
                'api/v1/factor/module-access/revoke',
                'api/v1/factor/module-access/authorize',
                'api/v1/factor/module-users/onboard',
                'api/v1/factor/bank/save',
                'api/v1/factor/bank/archive',
                'api/v1/factor/bank/verify',
                'api/v1/factor/bank/destination',
                'api/v1/factor/documents/save',
                'api/v1/factor/documents/upload',
                'api/v1/factor/documents/file',
                'api/v1/factor/documents/verify',
                'api/v1/factor/documents/archive',
                'api/v1/factor/documents/discard',
                'api/v1/factor/statutory/save',
                'api/v1/factor/brand-profile/logo',
                'api/factor/grid',
                'api/factor/identity',
                'api/factor/identity/lookup',
                'api/factor/identity/candidates',
                'api/factor/identity/labels',
                'api/factor/membership',
                'api/factor/membership/check',
                'api/factor/membership/list',
                'api/factor/membership/branches',
                'api/factor/membership/authorize',
                'api/factor/module-access',
                'api/factor/module-access/check',
                'api/factor/module-access/list',
                'api/factor/employee-directory',
                'api/factor/ownership/check',
                'api/factor/bank',
                'api/factor/bank/get',
                'api/factor/bank/destination/current',
                'api/factor/documents',
                'api/factor/documents/types',
                'api/factor/statutory',
                'api/factor/statutory/get',
                'api/factor/brand-profile',
                'api/factor/module-access/grant',
                'api/factor/module-access/revoke',
                'api/factor/module-access/authorize',
                'api/factor/module-users/onboard',
                'api/factor/bank/save',
                'api/factor/bank/archive',
                'api/factor/bank/verify',
                'api/factor/bank/destination',
                'api/factor/documents/save',
                'api/factor/documents/upload',
                'api/factor/documents/file',
                'api/factor/documents/verify',
                'api/factor/documents/archive',
                'api/factor/documents/discard',
                'api/factor/statutory/save',
                'api/factor/brand-profile/logo',
            ]
        ],
    ],
    'after' => [
        'toolbar',
        // 'honeypot',
    ],
];

    /**
     * List of filter aliases that works on a
     * particular HTTP method (GET, POST, etc.).
     *
     * Example:
     * 'post' => ['csrf', 'throttle']
     *
     * @var array
     */
    public $methods = [];

    /**
     * List of filter aliases that should run on any
     * before or after URI patterns.
     *
     * Example:
     * 'isLoggedIn' => ['before' => ['account/*', 'profiles/*']]
     *
     * @var array
     */
    public $filters = [
        'gridwebsso' => [
            'before' => [
                'grid',
                'grid/*',
                'grid-chat',
                'grid-chat/*',
                'grid_chat',
                'grid_chat/*',
                'app-web-entry/open',
                'app-home-page/rating',
                'app-home-page/profile-photo',
            ],
        ],
        'gridsync' => [
            'before' => [
            ],
        ],
        'mobilepush' => [
            'before' => [
                'api/register_device_token',
                'grid-chat/api/push/native-token',
                'grid_chat/api/push/native-token',
                'api/call_action',
                'api/call/decline',
                'grid-chat/api/call/decline',
                'grid_chat/api/call/decline',
                'grid-chat/api/chat/send',
                'grid-chat/api/chat/read',
                'grid-chat/api/chat/call_invite',
                'grid-chat/api/call/notify',
                'grid_chat/api/call/notify',
                'grid_chat/api/chat/send',
                'grid_chat/api/chat/read',
                'grid_chat/api/chat/call_invite',
                'app-home-page/api',
                'app-home-page/api/*',
                'api/track',
                'api/track/*',
            ],
        ],
    ];
}
