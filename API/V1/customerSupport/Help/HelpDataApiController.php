<?php

namespace Api\V1\customerSupport\Help;

use Api\V1\customerSupport\HelpCenterController;

/**
 * Help Center and signed public-help JSON.
 * PHP 7.4.33 compatible.
 */
class HelpDataApiController extends HelpCenterController
{
    public function home()
    {
        return $this->respond(function () {
            return $this->homePayload();
        });
    }

    public function search()
    {
        return $this->respond(function () {
            return $this->searchPayload();
        });
    }

    public function category($slug)
    {
        return $this->respond(function () use ($slug) {
            $payload = $this->categoryPayload($slug);
            if ($payload === null) {
                return $this->fail('That Help Center category is not available.', 404);
            }

            return $this->ok($payload);
        });
    }

    public function section($slug)
    {
        return $this->respond(function () use ($slug) {
            $payload = $this->sectionPayload($slug);
            if ($payload === null) {
                return $this->fail('That Help Center section is not available.', 404);
            }

            return $this->ok($payload);
        });
    }

    public function article($slug)
    {
        return $this->respond(function () use ($slug) {
            return $this->articlePayload($slug);
        });
    }

    protected function respond($callback)
    {
        try {
            $result = $callback();
            if (is_object($result) && method_exists($result, 'getStatusCode')) {
                return $result;
            }

            return $this->ok($result);
        } catch (\Throwable $e) {
            $message = $e->getMessage();
            $status = ($message === 'Choose a customer account before opening Customer Support.' || $message === 'Access denied.') ? 403 : 500;
            if ($status === 500) {
                $message = 'Unable to load the Help Center.';
            }

            return $this->fail($message, $status);
        }
    }

    protected function ok($data)
    {
        return $this->response->setJSON(array('success' => true, 'data' => $data));
    }

    protected function fail($message, $status)
    {
        return $this->response->setStatusCode($status)->setJSON(array(
            'success' => false,
            'message' => $message
        ));
    }
}
