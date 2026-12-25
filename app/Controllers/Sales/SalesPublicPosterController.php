<?php

namespace App\Controllers\Sales;

use App\Services\Crm\Social\CrmInstagramPosterMediaService;
use CodeIgniter\Controller;

/**
 * Public JPEG for one published Instagram poster.
 * Does not list files/Users and does not require a staff session.
 */
class SalesPublicPosterController extends Controller
{
    public function show($userId = 0, $brand = '', $name = '')
    {
        try {
            $path = (new CrmInstagramPosterMediaService())->publicFile((int) $userId, (string) $brand, (string) $name);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(404)->setContentType('text/plain')->setBody('Not found');
        }
        $bytes = file_get_contents($path);
        if (!is_string($bytes) || substr($bytes, 0, 3) !== "\xFF\xD8\xFF") {
            return $this->response->setStatusCode(404)->setContentType('text/plain')->setBody('Not found');
        }
        return $this->response
            ->setStatusCode(200)
            ->setContentType('image/jpeg')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'public, max-age=86400')
            ->setBody($bytes);
    }
}
