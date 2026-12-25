<?php

namespace App\Services\CustomerSupport;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Security\Exceptions\SecurityException;
use Config\Services;

/**
 * Applies the central E-Factor CSRF token to Customer Support browser routes.
 *
 * Uses Config\Security and Services::security()->verify().
 * It does not create a second token.
 * When App csrf_protection is enabled, the central csrf filter already
 * verifies these browser routes, so this filter does not verify again.
 * Non-POST requests only receive the existing CSRF cookie.
 * PHP 7.4.33 compatible.
 */
class CustomerSupportCsrf implements FilterInterface
{
    /**
     * @param RequestInterface $request
     * @param array|null $arguments
     * @return mixed
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        if ($request->isCLI()) {
            return;
        }

        if ($this->centralCsrfAlreadyApplies()) {
            return;
        }

        $security = Services::security();

        try {
            $security->verify($request);
        } catch (SecurityException $e) {
            return $this->rejectInvalidToken($request, $e);
        } catch (\Throwable $e) {
            // Never surface CSRF/session edge failures as a Whoops 500 page.
            log_message(
                'error',
                'Customer Support CSRF filter failure: '
                . $e->getMessage()
                . ' at '
                . $e->getFile()
                . ':'
                . $e->getLine()
            );
            return $this->rejectInvalidToken($request, $e);
        }
    }

    /**
     * @param RequestInterface $request
     * @param \Throwable $e
     * @return mixed
     */
    private function rejectInvalidToken(RequestInterface $request, $e)
    {
        $message = 'Your session token expired or did not match this page. Reload Teams and try again.';
        if ($this->wantsJson($request)) {
            return Services::response()
                ->setStatusCode(403)
                ->setJSON(array(
                    'success' => false,
                    'code' => 'CSRF_INVALID',
                    'message' => $message
                ));
        }

        try {
            return redirect()
                ->to(site_url('customer-support/teams'))
                ->with('customer_support_error', $message);
        } catch (\Throwable $redirectError) {
            return Services::response()
                ->setStatusCode(403)
                ->setBody($message);
        }
    }

    /**
     * @param RequestInterface $request
     * @param ResponseInterface $response
     * @param array|null $arguments
     * @return void
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    /**
     * Global csrf already calls Security::verify() for these routes
     * when csrf_protection is on. A second call would reject a valid token.
     *
     * @return bool
     */
    private function centralCsrfAlreadyApplies()
    {
        $app = config('App');

        return $app && !empty($app->csrf_protection);
    }

    /**
     * @param RequestInterface $request
     * @return bool
     */
    private function wantsJson(RequestInterface $request)
    {
        $requested = strtolower($request->getHeaderLine('X-Requested-With'));
        if ($requested === 'xmlhttprequest') {
            return true;
        }

        $accept = strtolower($request->getHeaderLine('Accept'));

        return strpos($accept, 'application/json') !== false;
    }
}
