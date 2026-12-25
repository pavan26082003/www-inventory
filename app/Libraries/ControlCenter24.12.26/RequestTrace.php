<?php

namespace App\Libraries\ControlCenter;

/**
 * Dev/admin request diagnostics for Control Center APIs.
 * PHP 7.4 compatible.
 */
class RequestTrace
{
    /** @var string */
    private static $requestId = '';

    /** @var float */
    private static $startedAt = 0.0;

    /** @var string */
    private static $source = 'control_center';

    /**
     * @return string
     */
    public static function begin($source = 'control_center')
    {
        if (self::$requestId === '') {
            try {
                self::$requestId = 'cc_' . bin2hex(random_bytes(8));
            } catch (\Throwable $e) {
                self::$requestId = 'cc_' . uniqid('', true);
            }
            self::$startedAt = microtime(true);
        }
        if ($source !== '') {
            self::$source = (string) $source;
        }
        return self::$requestId;
    }

    /**
     * @return string
     */
    public static function id()
    {
        if (self::$requestId === '') {
            return self::begin();
        }
        return self::$requestId;
    }

    /**
     * @param string $source
     * @return void
     */
    public static function setSource($source)
    {
        self::$source = (string) $source;
    }

    /**
     * @return array{request_id:string,ms:int,source:string}
     */
    public static function meta()
    {
        self::begin();
        $ms = (int) round((microtime(true) - self::$startedAt) * 1000);
        return array(
            'request_id' => self::$requestId,
            'ms' => $ms,
            'source' => self::$source,
        );
    }

    /**
     * @param string $route
     * @param int $status
     * @return void
     */
    public static function log($route, $status = 200)
    {
        $enabled = (defined('ENVIRONMENT') && ENVIRONMENT !== 'production');
        if (!$enabled) {
            return;
        }
        $meta = self::meta();
        $line = sprintf(
            '[CC-TRACE] id=%s route=%s status=%d ms=%d source=%s',
            $meta['request_id'],
            $route,
            (int) $status,
            (int) $meta['ms'],
            $meta['source']
        );
        @error_log($line);
    }
}
