<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

/**
 * Sales media uploads (profile photo, company logo).
 * PHP 7.4 compatible.
 */
class SalesMediaApiController extends SalesBaseController
{
    public function uploadProfilePhoto()
    {
        try {
            $context = $this->getSalesContext();
            $userId = (int) ($context['user_id'] ?? 0);
            if ($userId <= 0) {
                return $this->salesJsonError('User context is required.', 422);
            }

            $file = $this->request->getFile('profile_photo');
            $saved = $this->storeUpload($file, 'profile_photo', 'uploads/sales/profiles/' . $userId, array('jpg', 'jpeg', 'png', 'webp'), 3 * 1024 * 1024);
            $url = $this->publicUrl($saved['path']);

            return $this->salesJsonSuccess(array(
                'path' => $saved['path'],
                'url' => $url,
                'kind' => 'profile_photo',
            ), 'Profile photo updated.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function uploadCompanyLogo()
    {
        try {
            $context = $this->getSalesContext();
            $brandId = (int) ($context['brand_id'] ?? 0);
            $folderKey = $brandId > 0 ? (string) $brandId : 'default';

            $file = $this->request->getFile('company_logo');
            $saved = $this->storeUpload($file, 'company_logo', 'uploads/sales/company/' . $folderKey, array('jpg', 'jpeg', 'png', 'webp', 'svg'), 3 * 1024 * 1024);
            $url = $this->publicUrl($saved['path']);

            return $this->salesJsonSuccess(array(
                'path' => $saved['path'],
                'url' => $url,
                'kind' => 'company_logo',
            ), 'Company logo updated.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function uploadDocumentFile()
    {
        try {
            $context = $this->getSalesContext();
            $brandId = (int) ($context['brand_id'] ?? 0);
            $folderKey = $brandId > 0 ? (string) $brandId : 'default';
            $kind = strtolower((string) ($this->request->getPost('kind') ?? 'photo'));
            if (!in_array($kind, array('photo', 'pdf', 'logo', 'email'), true)) {
                $kind = 'photo';
            }
            $file = $this->request->getFile('file');
            if ($kind === 'pdf') {
                $saved = $this->storeUpload($file, 'document_pdf', 'uploads/sales/docs/' . $folderKey, array('pdf'), 8 * 1024 * 1024);
            } elseif ($kind === 'email') {
                $saved = $this->storeUpload($file, 'email_file', 'uploads/sales/email/' . $folderKey, array('jpg', 'jpeg', 'png', 'webp', 'pdf'), 8 * 1024 * 1024);
            } else {
                $saved = $this->storeUpload($file, 'document_photo', 'uploads/sales/docs/' . $folderKey, array('jpg', 'jpeg', 'png', 'webp'), 5 * 1024 * 1024);
            }
            $url = $this->publicUrl($saved['path']);

            return $this->salesJsonSuccess(array(
                'path' => $saved['path'],
                'url' => $url,
                'kind' => $kind,
            ), 'File uploaded.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    /**
     * @param mixed $file
     * @param string $label
     * @param string $relativeDir
     * @param array $allowed
     * @param int $maxBytes
     * @return array
     */
    protected function storeUpload($file, $label, $relativeDir, array $allowed, $maxBytes = 3145728)
    {
        if (!$file || !$file->isValid()) {
            throw new \InvalidArgumentException('Please choose a valid ' . str_replace('_', ' ', $label) . ' file.');
        }

        if ((int) $file->getSize() > (int) $maxBytes) {
            throw new \InvalidArgumentException('File is larger than the allowed size.');
        }

        $extension = strtolower((string) $file->getClientExtension());
        if (!in_array($extension, $allowed, true)) {
            throw new \InvalidArgumentException('Allowed types: ' . strtoupper(implode(', ', $allowed)) . '.');
        }

        $directory = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);
        if (!is_dir($directory)) {
            if (!@mkdir($directory, 0775, true) && !is_dir($directory)) {
                throw new \RuntimeException('Unable to create upload folder.');
            }
        }

        $newName = $label . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
        $file->move($directory, $newName, true);
        $path = rtrim(str_replace('\\', '/', $relativeDir), '/') . '/' . $newName;

        return array(
            'path' => $path,
            'name' => $newName,
        );
    }

    protected function publicUrl(string $relativePath): string
    {
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
        return rtrim(base_url($relativePath), '/');
    }
}
