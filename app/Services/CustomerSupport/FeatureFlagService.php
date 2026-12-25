<?php

namespace App\Services\CustomerSupport;

/**
 * Platform feature flags. Defaults ON when no row exists.
 * Flags are not RBAC.
 * PHP 7.4.33 compatible.
 */
class FeatureFlagService
{
    /** @var SettingsService|null */
    protected static $settings;

    public static function enabled($feature)
    {
        $feature = strtolower(trim((string) $feature));
        if ($feature === '') {
            return true;
        }

        try {
            if (!self::$settings) {
                self::$settings = new SettingsService();
            }
            $value = self::$settings->get('features', $feature, 1);
            return !empty($value);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support feature flag lookup failed [' . $feature . ']');
            $failClosed = array('api' => true);
            if (!empty($failClosed[$feature])) {
                return false;
            }
            return true;
        }
    }
}
