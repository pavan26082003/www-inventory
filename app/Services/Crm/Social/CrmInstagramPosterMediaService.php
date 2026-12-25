<?php

namespace App\Services\Crm\Social;

use App\Models\Crm\CrmCampaignModel;
use App\Services\Crm\CrmCampaignService;
use Config\SalesInstagramConfig;

/**
 * Saves a campaign poster in the existing user file tree and exposes one JPEG.
 * Path: files/Users/{authorized_user_id}/sales&crm/campigns/posters/{brand}/
 * PHP 7.4 compatible. The rest of files/Users stays private.
 */
class CrmInstagramPosterMediaService
{
    const MAX_BYTES = 8388608;
    const MODULE_DIR = 'sales&crm';
    const AREA_DIR = 'campigns';
    const POSTER_DIR = 'posters';

    public function storeForCampaign(array $context, $campaignRef, string $image): array
    {
        $model = new CrmCampaignModel();
        $row = (new CrmCampaignService())->resolve($context, $campaignRef);
        if (!$row) {
            throw new \InvalidArgumentException('Campaign not found.');
        }
        $workflow = $this->workflow($row);
        $existing = $this->publication($row);
        if ($existing['media_id'] !== '') {
            throw new \InvalidArgumentException('This campaign already has Instagram media ' . $existing['media_id'] . '. It was not published again.');
        }
        $stored = $this->storePublicImage($this->brandKey($context, $row), $image, $context);
        $message = isset($workflow['message']) && is_array($workflow['message']) ? $workflow['message'] : array();
        $message['media_url'] = $stored['image_url'];
        $workflow['message'] = $message;
        $workflow['instagram_image'] = array(
            'url' => $stored['image_url'],
            'width' => $stored['width'],
            'height' => $stored['height'],
            'bytes' => $stored['bytes'],
        );
        $model->updateRow($context, (int) $row['id'], array('meta_json' => json_encode($workflow)));
        unset($stored['path']);
        return $stored;
    }

    public function storePublicImage(string $brand, string $image, array $context = array()): array
    {
        $userId = $this->storageUserId($context);
        $jpeg = $this->toJpeg($this->decodeImage($image));
        $path = $this->writeJpeg($userId, $brand, $jpeg['bytes']);
        $url = $this->publicUrl($userId, $brand, basename($path));
        try {
            $this->assertMetaCanFetch($url);
        } catch (\Throwable $e) {
            if (is_file($path)) {
                @unlink($path);
            }
            throw $e;
        }
        return array(
            'image_url' => $url,
            'width' => $jpeg['width'],
            'height' => $jpeg['height'],
            'bytes' => strlen($jpeg['bytes']),
            'path' => $path,
        );
    }

    public function publication(array $row): array
    {
        $workflow = $this->workflow($row);
        $ig = isset($workflow['instagram']) && is_array($workflow['instagram']) ? $workflow['instagram'] : array();
        return array(
            'media_id' => trim((string) ($ig['media_id'] ?? '')),
            'permalink' => trim((string) ($ig['permalink'] ?? '')),
            'image_url' => trim((string) ($ig['image_url'] ?? '')),
            'published_at' => trim((string) ($ig['published_at'] ?? '')),
        );
    }

    public function recordPublication(array $context, int $campaignId, array $result): void
    {
        $model = new CrmCampaignModel();
        $row = $model->findById($context, $campaignId);
        if (!$row) {
            throw new \InvalidArgumentException('Campaign not found.');
        }
        $mediaId = trim((string) ($result['media_id'] ?? ''));
        if ($mediaId === '') {
            throw new \InvalidArgumentException('Instagram did not return a media id. Nothing was marked published.');
        }
        $workflow = $this->workflow($row);
        $workflow['instagram'] = array(
            'media_id' => $mediaId,
            'permalink' => trim((string) ($result['permalink'] ?? '')),
            'image_url' => trim((string) ($result['image_url'] ?? '')),
            'published_at' => trim((string) ($result['published_at'] ?? '')) !== '' ? (string) $result['published_at'] : date('Y-m-d H:i:s'),
        );
        $workflow['last_error'] = '';
        $model->updateRow($context, $campaignId, array(
            'status' => 'Completed',
            'meta_json' => json_encode($workflow),
        ));
        $this->syncChannel($row, $workflow['instagram'], '');
        $this->syncRecipient($row, 'delivered', '');
    }

    public function recordFailure(array $context, int $campaignId, string $error): void
    {
        $model = new CrmCampaignModel();
        $row = $model->findById($context, $campaignId);
        if (!$row) {
            return;
        }
        if ($this->publication($row)['media_id'] !== '') {
            return;
        }
        $error = trim($error);
        if ($error === '') {
            $error = 'Instagram did not publish the post.';
        }
        $workflow = $this->workflow($row);
        $workflow['last_error'] = $error;
        $model->updateRow($context, $campaignId, array(
            'status' => 'Failed',
            'meta_json' => json_encode($workflow),
        ));
        $this->syncChannel($row, array(), $error);
        $this->syncRecipient($row, 'failed', $error);
    }

    protected function decodeImage(string $image): string
    {
        $image = trim($image);
        if ($image === '') {
            throw new \InvalidArgumentException('The rendered poster was empty.');
        }
        if (strlen($image) > 12000000) {
            throw new \InvalidArgumentException('The poster image is too large to publish.');
        }
        if (stripos($image, 'data:') === 0) {
            $comma = strpos($image, ',');
            if ($comma === false || stripos(substr($image, 0, $comma), 'base64') === false) {
                throw new \InvalidArgumentException('The poster upload was not a base64 image.');
            }
            $image = substr($image, $comma + 1);
        }
        $binary = base64_decode($image, true);
        if ($binary === false || strlen($binary) < 32) {
            throw new \InvalidArgumentException('The poster image could not be read.');
        }
        if (strlen($binary) > self::MAX_BYTES) {
            throw new \InvalidArgumentException('The poster image is larger than 8 MB.');
        }
        return $binary;
    }

    protected function toJpeg(string $binary): array
    {
        $info = $this->imageSize($binary);
        if ($info['type'] === 'jpeg' && $this->instagramReady($info['width'], $info['height'], strlen($binary))) {
            return array('bytes' => $binary, 'width' => $info['width'], 'height' => $info['height']);
        }
        if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
            throw new \RuntimeException('This poster is ' . $info['width'] . 'x' . $info['height'] . ' ' . strtoupper($info['type']) . '. PHP GD is not enabled, so it cannot be fitted to an Instagram JPEG. Nothing was published.');
        }
        $source = @imagecreatefromstring($binary);
        if (!$source) {
            throw new \InvalidArgumentException('The poster image could not be decoded.');
        }
        if (function_exists('imagepalettetotruecolor')) {
            @imagepalettetotruecolor($source);
        }
        $canvas = $this->fitInstagram($source);
        imagedestroy($source);
        $quality = 90;
        $bytes = $this->jpegBytes($canvas, $quality);
        while (strlen($bytes) > self::MAX_BYTES && $quality > 55) {
            $quality -= 15;
            $bytes = $this->jpegBytes($canvas, $quality);
        }
        $width = imagesx($canvas);
        $height = imagesy($canvas);
        imagedestroy($canvas);
        if (!$this->instagramReady($width, $height, strlen($bytes)) || substr($bytes, 0, 3) !== "\xFF\xD8\xFF") {
            throw new \InvalidArgumentException('The poster could not be saved as an Instagram JPEG under 8 MB.');
        }
        return array('bytes' => $bytes, 'width' => $width, 'height' => $height);
    }

    protected function instagramReady(int $width, int $height, int $bytes): bool
    {
        if ($width < 320 || $height < 320 || $width > 4096 || $height > 4096 || $bytes > self::MAX_BYTES || $height < 1) {
            return false;
        }
        $ratio = $width / $height;
        return $ratio >= 0.8 && $ratio <= 1.91;
    }

    protected function imageSize(string $binary): array
    {
        if (substr($binary, 0, 3) === "\xFF\xD8\xFF") {
            $offset = 2;
            $len = strlen($binary);
            while ($offset + 9 < $len) {
                if ($binary[$offset] !== "\xFF") {
                    break;
                }
                $marker = ord($binary[$offset + 1]);
                if ($marker === 0xD8 || $marker === 0xD9) {
                    $offset += 2;
                    continue;
                }
                if ($marker === 0x01 || ($marker >= 0xD0 && $marker <= 0xD7)) {
                    $offset += 2;
                    continue;
                }
                $segLen = (ord($binary[$offset + 2]) << 8) + ord($binary[$offset + 3]);
                if ($segLen < 2 || $offset + 2 + $segLen > $len) {
                    break;
                }
                $sof = ($marker >= 0xC0 && $marker <= 0xC3)
                    || ($marker >= 0xC5 && $marker <= 0xC7)
                    || ($marker >= 0xC9 && $marker <= 0xCB)
                    || ($marker >= 0xCD && $marker <= 0xCF);
                if ($sof) {
                    return array(
                        'type' => 'jpeg',
                        'height' => (ord($binary[$offset + 5]) << 8) + ord($binary[$offset + 6]),
                        'width' => (ord($binary[$offset + 7]) << 8) + ord($binary[$offset + 8]),
                    );
                }
                $offset += 2 + $segLen;
            }
            throw new \InvalidArgumentException('The JPEG dimensions could not be read.');
        }
        if (substr($binary, 0, 8) === "\x89PNG\r\n\x1a\n" && strlen($binary) >= 24) {
            $width = unpack('N', substr($binary, 16, 4));
            $height = unpack('N', substr($binary, 20, 4));
            return array(
                'type' => 'png',
                'width' => (int) ($width[1] ?? 0),
                'height' => (int) ($height[1] ?? 0),
            );
        }
        throw new \InvalidArgumentException('Instagram posters must be a JPEG or PNG image.');
    }

    protected function fitInstagram($image)
    {
        $srcW = imagesx($image);
        $srcH = imagesy($image);
        if ($srcW < 1 || $srcH < 1) {
            throw new \InvalidArgumentException('The poster has no visible size.');
        }
        $ratio = $srcW / $srcH;
        $canvasW = $srcW;
        $canvasH = $srcH;
        if ($ratio > 1.91) {
            $canvasH = (int) round($srcW / 1.91);
        } elseif ($ratio < 0.8) {
            $canvasW = (int) round($srcH * 0.8);
        }
        $scale = 1.0;
        $long = max($canvasW, $canvasH);
        if ($long > 1440) {
            $scale = 1440 / $long;
        }
        $short = min($canvasW, $canvasH) * $scale;
        if ($short < 320) {
            $scale = $scale * (320 / max(1, $short));
        }
        $outW = max(320, (int) round($canvasW * $scale));
        $outH = max(320, (int) round($canvasH * $scale));
        $dstW = max(1, (int) round($srcW * $scale));
        $dstH = max(1, (int) round($srcH * $scale));
        $ox = (int) floor(($outW - $dstW) / 2);
        $oy = (int) floor(($outH - $dstH) / 2);
        $canvas = imagecreatetruecolor($outW, $outH);
        $rgb = imagecolorat($image, 0, 0);
        $color = imagecolorallocate($canvas, ($rgb >> 16) & 255, ($rgb >> 8) & 255, $rgb & 255);
        imagefilledrectangle($canvas, 0, 0, $outW, $outH, $color);
        imagecopyresampled($canvas, $image, $ox, $oy, 0, 0, $dstW, $dstH, $srcW, $srcH);
        return $canvas;
    }

    protected function jpegBytes($image, int $quality): string
    {
        ob_start();
        imagejpeg($image, null, $quality);
        $bytes = ob_get_clean();
        return is_string($bytes) ? $bytes : '';
    }

    protected function writeJpeg(int $userId, string $brand, string $bytes): string
    {
        $dir = $this->posterDirectory($userId, $brand, true);
        $name = bin2hex(random_bytes(16)) . '.jpg';
        $path = $dir . DIRECTORY_SEPARATOR . $name;
        if (@file_put_contents($path, $bytes, LOCK_EX) === false) {
            throw new \RuntimeException(
                'The poster image could not be written to ' . $dir
                . '. The web server needs write access to that folder (directories 755, files 644). Instagram was not called.'
            );
        }
        @chmod($path, 0644);
        return $path;
    }

    /**
     * The signed-in Factor user. Never a client-supplied id and never a fixed account.
     *
     * @param array<string,mixed> $context
     */
    protected function storageUserId(array $context): int
    {
        foreach (array('user_id', 'erp_user_id', 'external_user_id') as $key) {
            $id = (int) ($context[$key] ?? 0);
            if ($id > 0) {
                return $id;
            }
        }
        throw new \InvalidArgumentException('The signed-in user has no file-storage id, so the poster was not saved.');
    }

    protected function usersDirectoryName(): string
    {
        $files = rtrim((string) FCPATH, '\\/') . DIRECTORY_SEPARATOR . 'files';
        if (is_dir($files . DIRECTORY_SEPARATOR . 'Users')) {
            return 'Users';
        }
        if (is_dir($files . DIRECTORY_SEPARATOR . 'users')) {
            return 'users';
        }
        return 'Users';
    }

    protected function posterDirectory(int $userId, string $brand, bool $create): string
    {
        if ($userId <= 0) {
            throw new \InvalidArgumentException('The signed-in user has no file-storage id, so the poster was not saved.');
        }
        $brand = $this->safeBrand($brand);
        $files = rtrim((string) FCPATH, '\\/') . DIRECTORY_SEPARATOR . 'files';
        $users = $files . DIRECTORY_SEPARATOR . $this->usersDirectoryName();
        $dir = $users
            . DIRECTORY_SEPARATOR . $userId
            . DIRECTORY_SEPARATOR . self::MODULE_DIR
            . DIRECTORY_SEPARATOR . self::AREA_DIR
            . DIRECTORY_SEPARATOR . self::POSTER_DIR
            . DIRECTORY_SEPARATOR . $brand;
        if (!is_dir($dir)) {
            if (!$create) {
                throw new \InvalidArgumentException('Poster not found.');
            }
            if (!@mkdir($dir, 0755, true) && !is_dir($dir)) {
                throw new \RuntimeException(
                    'Cannot create ' . $dir . '. On the server, give the Apache user write access to files/'
                    . $this->usersDirectoryName() . '/' . $userId . '/sales&crm only (directories 755, files 644, not 777). '
                    . 'If SELinux is enforcing, label that sales&crm directory httpd_sys_rw_content_t. Instagram was not called.'
                );
            }
        }
        $filesReal = realpath($files);
        $dirReal = realpath($dir);
        $filesNorm = $filesReal ? strtolower(str_replace('\\', '/', $filesReal)) : '';
        $dirNorm = $dirReal ? strtolower(str_replace('\\', '/', $dirReal)) : '';
        $expected = '/' . strtolower($this->usersDirectoryName()) . '/' . $userId . '/sales&crm/campigns/posters/' . strtolower($brand);
        if ($filesNorm === '' || $dirNorm === '' || substr($dirNorm, -strlen($expected)) !== $expected) {
            throw new \RuntimeException('The poster path was rejected.');
        }
        return $dirReal;
    }

    public function publicFile(int $userId, string $brand, string $name): string
    {
        $brand = $this->safeBrand($brand);
        if ($userId <= 0 || !preg_match('/^[a-f0-9]{32}\.jpg$/', $name)) {
            throw new \InvalidArgumentException('Poster not found.');
        }
        $path = $this->posterDirectory($userId, $brand, false) . DIRECTORY_SEPARATOR . $name;
        if (!is_file($path)) {
            throw new \InvalidArgumentException('Poster not found.');
        }
        $real = realpath($path);
        $dirNorm = strtolower(str_replace('\\', '/', (string) realpath(dirname($path))));
        $fileNorm = $real ? strtolower(str_replace('\\', '/', $real)) : '';
        if ($fileNorm === '' || strpos($fileNorm, $dirNorm . '/') !== 0) {
            throw new \InvalidArgumentException('Poster not found.');
        }
        $handle = fopen($real, 'rb');
        $magic = $handle ? fread($handle, 3) : '';
        if ($handle) {
            fclose($handle);
        }
        if ($magic !== "\xFF\xD8\xFF") {
            throw new \InvalidArgumentException('Poster not found.');
        }
        return $real;
    }

    protected function publicUrl(int $userId, string $brand, string $name): string
    {
        $brand = $this->safeBrand($brand);
        if ($userId <= 0 || !preg_match('/^[a-f0-9]{32}\.jpg$/', $name)) {
            throw new \RuntimeException('The poster file name was rejected.');
        }
        $base = rtrim((string) SalesInstagramConfig::WEBHOOK_PUBLIC_BASE, '/');
        return $base . '/crm/posters/' . $userId . '/' . rawurlencode($brand) . '/' . $name;
    }

    public function assertMetaCanFetch(string $url): void
    {
        if (!preg_match('#^https://efactor\.tech/crm/posters/[0-9]+/[A-Za-z0-9_%-]+/[a-f0-9]{32}\.jpg$#', $url)) {
            throw new \InvalidArgumentException('The image URL is not a public E-Factor poster address. Instagram was not called.');
        }
        if (stripos($url, 'localhost') !== false || strpos($url, '127.0.0.1') !== false || stripos($url, '/index.php/') !== false) {
            throw new \InvalidArgumentException('Instagram was not called because the image URL is not publicly reachable.');
        }
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('The server cannot verify the public image URL because curl is unavailable. Instagram was not called.');
        }
        $ch = curl_init($url);
        $opts = array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_USERAGENT => 'facebookexternalhit/1.1',
            CURLOPT_HTTPHEADER => array('Accept: image/jpeg'),
        );
        $ca = $this->caBundle();
        if ($ca !== '') {
            $opts[CURLOPT_CAINFO] = $ca;
        }
        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $type = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $err = curl_error($ch);
        curl_close($ch);
        $body = is_string($raw) ? substr($raw, $headerSize) : '';
        if ($raw === false || $code !== 200 || strlen($body) < 100 || substr($body, 0, 3) !== "\xFF\xD8\xFF") {
            throw new \InvalidArgumentException(
                'Meta cannot retrieve the poster at ' . $url
                . ' (HTTP ' . $code . ($err !== '' ? ', ' . $err : '') . '). '
                . 'The file is on this server only if that address serves this site. Instagram was not called and the campaign was not marked published.'
            );
        }
        if ($type !== '' && stripos($type, 'image/jpeg') !== 0 && stripos($type, 'image/jpg') !== 0) {
            throw new \InvalidArgumentException('The public URL returned ' . $type . ' instead of a JPEG. Instagram was not called.');
        }
    }

    protected function caBundle(): string
    {
        $candidates = array(
            (string) ini_get('curl.cainfo'),
            (string) ini_get('openssl.cafile'),
            dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'cacert.pem',
            'C:/Program Files/Ampps/php/extras/ssl/cacert.pem',
        );
        foreach ($candidates as $path) {
            if ($path !== '' && is_file($path)) {
                return $path;
            }
        }
        return '';
    }

    protected function brandKey(array $context, array $row): string
    {
        $brand = trim((string) ($row['factor_brand_id'] ?? ''));
        if ($brand === '') {
            $brand = trim((string) ($context['factor_brand_id'] ?? ''));
        }
        if ($brand === '') {
            $brand = 'brand' . (int) ($row['brand_id'] ?? 0);
        }
        return $this->safeBrand($brand);
    }

    protected function safeBrand(string $brand): string
    {
        $brand = preg_replace('/[^A-Za-z0-9_-]/', '', $brand);
        $brand = is_string($brand) ? substr($brand, 0, 40) : '';
        return $brand !== '' ? $brand : 'brand';
    }

    protected function workflow(array $row): array
    {
        $decoded = json_decode((string) ($row['meta_json'] ?? ''), true);
        return is_array($decoded) ? $decoded : array();
    }

    protected function syncChannel(array $campaign, array $instagram, string $error): void
    {
        try {
            $model = new CrmCampaignModel();
            if (!$model->tableExists('crm_campaign_channels')) {
                return;
            }
            $db = $model->db();
            $existing = $db->table('crm_campaign_channels')
                ->where('campaign_id', (int) $campaign['id'])
                ->where('provider_key', 'instagram')
                ->get()->getRowArray();
            $now = date('Y-m-d H:i:s');
            $published = $error === '' && trim((string) ($instagram['media_id'] ?? '')) !== '';
            $data = array(
                'media_url' => $published ? (string) ($instagram['image_url'] ?? '') : ($existing['media_url'] ?? null),
                'status' => $published ? 'Published' : 'Failed',
                'external_post_id' => $published ? (string) $instagram['media_id'] : ($existing['external_post_id'] ?? null),
                'external_permalink' => $published ? (string) ($instagram['permalink'] ?? '') : ($existing['external_permalink'] ?? null),
                'published_at' => $published ? (string) ($instagram['published_at'] ?? $now) : ($existing['published_at'] ?? null),
                'error_message' => $published ? null : mb_substr($error, 0, 480),
                'updated_at' => $now,
            );
            if ($existing) {
                $db->table('crm_campaign_channels')->where('id', (int) $existing['id'])->update($data);
                return;
            }
            $data['company_id'] = (int) ($campaign['company_id'] ?? 0);
            $data['brand_id'] = (int) ($campaign['brand_id'] ?? 0);
            $data['campaign_id'] = (int) $campaign['id'];
            $data['provider_key'] = 'instagram';
            $data['publish_mode'] = 'same';
            $data['created_at'] = $now;
            $db->table('crm_campaign_channels')->insert($data);
        } catch (\Throwable $e) {
        }
    }

    protected function syncRecipient(array $campaign, string $status, string $error): void
    {
        try {
            $model = new CrmCampaignModel();
            if (!$model->tableExists('crm_campaign_recipients')) {
                return;
            }
            $db = $model->db();
            $campaignId = (int) $campaign['id'];
            $now = date('Y-m-d H:i:s');
            $rows = $db->table('crm_campaign_recipients')
                ->where('campaign_id', $campaignId)
                ->where('source_type', 'instagram')
                ->get()->getResultArray();
            $patch = array(
                'status' => $status,
                'error_text' => $error !== '' ? mb_substr($error, 0, 480) : '',
                'sent_at' => $status === 'failed' ? null : $now,
            );
            if ($rows) {
                $db->table('crm_campaign_recipients')
                    ->where('campaign_id', $campaignId)
                    ->where('source_type', 'instagram')
                    ->update($patch);
                return;
            }
            $db->table('crm_campaign_recipients')->insert(array(
                'company_id' => (int) ($campaign['company_id'] ?? 0),
                'brand_id' => (int) ($campaign['brand_id'] ?? 0),
                'campaign_id' => $campaignId,
                'source_type' => 'instagram',
                'source_id' => $campaignId,
                'name' => 'Instagram',
                'company_name' => 'Instagram',
                'email' => '',
                'phone' => '',
                'status' => $status,
                'error_text' => $patch['error_text'],
                'sent_at' => $patch['sent_at'],
                'created_at' => $now,
            ));
        } catch (\Throwable $e) {
        }
    }
}
