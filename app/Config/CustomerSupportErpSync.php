<?php

namespace Config;

/**
 * Local schedule hint for ERP module synchronization.
 * This does not install a cron job or change server configuration.
 * PHP 7.4.33 compatible.
 */
class CustomerSupportErpSync
{
    /**
     * @return int
     */
    public static function intervalMinutes()
    {
        $value = getenv('CS_ERP_SYNC_INTERVAL_MINUTES');
        if (!is_string($value) || trim($value) === '' || !preg_match('/^[1-9][0-9]*$/', trim($value))) {
            return 30;
        }
        $minutes = (int) trim($value);
        if ($minutes < 5) {
            return 5;
        }
        if ($minutes > 1440) {
            return 1440;
        }

        return $minutes;
    }
}
