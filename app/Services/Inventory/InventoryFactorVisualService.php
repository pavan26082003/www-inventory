<?php

namespace App\Services\Inventory;

use App\Services\ERP\CanonicalBrandId;
use App\Services\Factor\FactorConnection;

/**
 * Company logo and profile photo, using the same Factor files as HRMS.
 * Logo: brands.brandlogo, then brands.img_path.
 * Photo: users.image.
 * PHP 7.4 compatible.
 */
class InventoryFactorVisualService
{
    public function brandLogoPath(string $brandId): string
    {
        $brandId = CanonicalBrandId::grantBrandKey($brandId);
        if ($brandId === '') {
            return '';
        }
        try {
            $db = FactorConnection::mysqli();
            $stmt = $db->prepare('SELECT brandlogo, img_path FROM brands WHERE brand_id = ? LIMIT 1');
            if (!$stmt) {
                return '';
            }
            $stmt->bind_param('s', $brandId);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result ? $result->fetch_assoc() : null;
            $stmt->close();
            if (!is_array($row)) {
                return '';
            }
            foreach (array($row['brandlogo'] ?? '', $row['img_path'] ?? '') as $raw) {
                $path = $this->brandImagePath((string) $raw);
                if ($path !== '' && $this->fileExists($path)) {
                    return $path;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Inventory Factor brand logo resolve failed: ' . $e->getMessage());
        }
        return '';
    }

    public function userPhotoPath(int $factorUserId): string
    {
        if ($factorUserId <= 0) {
            return '';
        }
        try {
            $db = FactorConnection::mysqli();
            $stmt = $db->prepare('SELECT image FROM users WHERE id = ? LIMIT 1');
            if (!$stmt) {
                return '';
            }
            $stmt->bind_param('i', $factorUserId);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result ? $result->fetch_assoc() : null;
            $stmt->close();
            $path = $this->userImagePath((string) ($row['image'] ?? ''));
            if ($path !== '' && $this->fileExists($path)) {
                return $path;
            }
        } catch (\Throwable $e) {
            log_message('error', 'Inventory Factor user image resolve failed: ' . $e->getMessage());
        }
        return '';
    }

    private function brandImagePath(string $raw): string
    {
        $raw = trim(str_replace('\\', '/', $raw));
        if ($raw === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $raw)) {
            $urlPath = parse_url($raw, PHP_URL_PATH);
            $raw = is_string($urlPath) ? ltrim($urlPath, '/') : '';
        }
        $raw = ltrim($raw, '/');
        if ($raw === '' || strpos($raw, '..') !== false) {
            return '';
        }
        $normalized = $this->publicPath($raw);
        if ($normalized !== '') {
            return $normalized;
        }
        if (strpos($raw, 'ControlCenter/') === 0 || strpos($raw, 'files/') === 0) {
            return $raw;
        }
        if (preg_match('/^[A-Za-z0-9._-]+$/', $raw) && preg_match('/\.(png|jpe?g|gif|webp|svg)$/i', $raw)) {
            return 'files/brand_logo/' . $raw;
        }
        return '';
    }

    private function userImagePath(string $raw): string
    {
        $raw = trim(str_replace('\\', '/', $raw));
        if ($raw === '') {
            return '';
        }
        $fileName = '';
        if ($raw[0] === 'a' || $raw[0] === 'O') {
            $parsed = @unserialize($raw);
            if (is_array($parsed)) {
                $fileName = basename((string) ($parsed['file_name'] ?? ($parsed['file'] ?? '')));
            }
        }
        if ($fileName === '') {
            if (preg_match('#^https?://#i', $raw)) {
                $urlPath = parse_url($raw, PHP_URL_PATH);
                $raw = is_string($urlPath) ? ltrim($urlPath, '/') : '';
            }
            $raw = ltrim($raw, '/');
            if (strpos($raw, 'files/') === 0 || strpos($raw, 'uploads/') === 0) {
                return $this->publicPath($raw);
            }
            $fileName = basename($raw);
        }
        if ($fileName === '' || strpos($fileName, '..') !== false) {
            return '';
        }
        if (!preg_match('/^[A-Za-z0-9._-]+$/', $fileName)) {
            return '';
        }
        return 'files/profile_images/' . $fileName;
    }

    private function publicPath(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path));
        if ($path === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $path)) {
            $urlPath = parse_url($path, PHP_URL_PATH);
            $path = is_string($urlPath) ? $urlPath : '';
        }
        $path = ltrim($path, '/');
        if (strpos($path, 'public/uploads/') === 0 || strpos($path, 'public/files/') === 0) {
            $path = substr($path, strlen('public/'));
        }
        if (strpos($path, 'users/') === 0 || strpos($path, 'brands/') === 0 || strpos($path, 'candidates/') === 0) {
            $path = 'files/' . $path;
        }
        if (strpos($path, 'uploads/') !== 0 && strpos($path, 'files/') !== 0) {
            return '';
        }
        if (strpos($path, '..') !== false) {
            return '';
        }
        return $path;
    }

    private function fileExists(string $path): bool
    {
        if ($path === '') {
            return false;
        }
        $relative = str_replace('/', DIRECTORY_SEPARATOR, $path);
        $candidates = array();
        if (!empty($_SERVER['DOCUMENT_ROOT'])) {
            $candidates[] = rtrim((string) $_SERVER['DOCUMENT_ROOT'], DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $relative;
        }
        if (defined('FCPATH')) {
            $candidates[] = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $relative;
        }
        foreach ($candidates as $filePath) {
            if (is_file($filePath)) {
                return true;
            }
        }
        return false;
    }
}
