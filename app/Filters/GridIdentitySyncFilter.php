<?php

namespace App\Filters;

use App\Services\Grid\GridIdentitySync;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Runs one paced GRID identity tick. The Filters.php path list is empty,
 * and this CodeIgniter version treats that as every request, so a failure
 * here must not take the page down.
 * PHP 7.4 compatible.
 */
class GridIdentitySyncFilter implements FilterInterface
{
    /**
     * @param mixed $arguments
     * @return mixed
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        try {
            GridIdentitySync::tick(false, true);
        } catch (\Throwable $e) {
            if (function_exists('log_message')) {
                log_message('error', 'GRID identity sync filter failed: ' . $e->getMessage());
            }
        }

        return null;
    }

    /**
     * @param mixed $arguments
     * @return mixed
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
