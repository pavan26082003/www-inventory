<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use DomainException;
use RuntimeException;

/**
 * Private JPEG storage under:
 * files/attendance/Face_Recognition/{brand}/{branch}/{employee}/...
 *
 * Database values store paths relative to that root (never absolute Windows paths,
 * never Base64 image payloads).
 */
final class AttendanceJpegStorage
{
    /** Size returned by the external employee-details face image URL. */
    public const PUBLISHED_WIDTH = 1280;
    public const PUBLISHED_HEIGHT = 720;
    /** Maximum stored enrollment edge; preserve the uploaded aspect ratio. */
    public const ENROLLMENT_MAX_SIDE = 1280;

    public static function root(): string
    {
        $root = rtrim(str_replace('\\', '/', FCPATH), '/') . '/files/attendance/Face_Recognition';
        if (!is_dir($root) && !@mkdir($root, 0700, true) && !is_dir($root)) {
            throw new RuntimeException('Attendance image storage directory is unavailable.');
        }
        if (is_link($root)) {
            throw new RuntimeException('Attendance image storage must not be a symbolic link.');
        }
        return $root;
    }

    public static function absolute(string $relativePath): string
    {
        $relativePath = str_replace('\\', '/', trim($relativePath, '/'));
        if ($relativePath === '' || strpos($relativePath, '..') !== false) {
            throw new DomainException('Invalid attendance image path.');
        }
        if (!preg_match('#^[A-Za-z0-9][A-Za-z0-9._/-]*\.jpe?g$#i', $relativePath)) {
            throw new DomainException('Invalid attendance image path.');
        }
        return self::root() . '/' . $relativePath;
    }

    /**
     * Convert supported image bytes (JPEG/PNG/WebP or data-URL) into a verified JPEG file.
     *
     * @return array{relative_path:string,absolute_path:string,width:int,height:int,byte_size:int,sha256:string,mime_type:string}
     */
    public function storeJpeg(
        string $brandId,
        string $branchId,
        int $hrmsEmployeeId,
        string $relativeSubdir,
        string $fileStem,
        string $sourceBytesOrDataUrl,
        int $maxBytes = 350000,
        int $frameWidth = 0,
        int $frameHeight = 0,
        int $maxSide = 960
    ): array {
        if (!preg_match('/^BR[A-Za-z0-9]{3,58}$/', $brandId) || !preg_match('/^BH[A-Za-z0-9]{3,58}$/', $branchId)) {
            throw new DomainException('Canonical Factor brand and branch identifiers are required for image storage.');
        }
        if ($hrmsEmployeeId <= 0) {
            throw new DomainException('Valid HRMS employee id is required for image storage.');
        }
        if (!preg_match('#^[a-z0-9][a-z0-9/_-]{0,80}$#', $relativeSubdir)) {
            throw new DomainException('Invalid attendance image subdirectory.');
        }
        if (!preg_match('#^[a-z0-9][a-z0-9_-]{0,80}$#', $fileStem)) {
            throw new DomainException('Invalid attendance image file name.');
        }
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagejpeg')) {
            throw new RuntimeException('PHP GD with JPEG support is required.');
        }

        $raw = $this->decodeIncomingImage($sourceBytesOrDataUrl, $maxBytes);
        $source = $this->createImageResource($raw['bytes'], $raw['mime']);
        $width = imagesx($source);
        $height = imagesy($source);
        if ($width < 48 || $height < 48 || $width > 4000 || $height > 4000) {
            imagedestroy($source);
            throw new DomainException('Enrollment photographs must be between 48×48 and 4000×4000 pixels.');
        }

        if ($frameWidth > 0 && $frameHeight > 0) {
            $canvas = self::containOnto($source, $frameWidth, $frameHeight);
        } else {
            $scale = min(1.0, max(1, $maxSide) / max($width, $height));
            $outW = max(1, (int) round($width * $scale));
            $outH = max(1, (int) round($height * $scale));
            $canvas = imagecreatetruecolor($outW, $outH);
            if (!$canvas) {
                imagedestroy($source);
                throw new RuntimeException('Could not allocate JPEG canvas.');
            }
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $outW, $outH, $width, $height);
        }
        imagedestroy($source);

        $relative = $brandId . '/' . $branchId . '/' . $hrmsEmployeeId . '/' . trim($relativeSubdir, '/') . '/' . $fileStem . '.jpg';
        $absolute = self::absolute($relative);
        $directory = dirname($absolute);
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            imagedestroy($canvas);
            throw new RuntimeException('Cannot create protected attendance image directory.');
        }

        $tmp = $absolute . '.tmp.' . bin2hex(random_bytes(4));
        $saved = @imagejpeg($canvas, $tmp, 86);
        imagedestroy($canvas);
        if (!$saved || !is_file($tmp)) {
            @unlink($tmp);
            throw new RuntimeException('JPEG image storage failed.');
        }

        // Re-open to verify the written file is a real JPEG.
        $verify = @getimagesize($tmp);
        if (!$verify || ($verify['mime'] ?? '') !== 'image/jpeg') {
            @unlink($tmp);
            throw new RuntimeException('Stored attendance image failed JPEG verification.');
        }
        if (!@rename($tmp, $absolute)) {
            @unlink($tmp);
            throw new RuntimeException('Could not finalize attendance JPEG file.');
        }
        @chmod($absolute, 0600);

        $bytes = (int) filesize($absolute);
        return array(
            'relative_path' => $relative,
            'absolute_path' => $absolute,
            'width' => (int) $verify[0],
            'height' => (int) $verify[1],
            'byte_size' => $bytes,
            'sha256' => hash_file('sha256', $absolute) ?: '',
            'mime_type' => 'image/jpeg',
        );
    }

    /**
     * Fit the complete stored JPEG inside the published 1280×720 frame.
     * White padding fills unused space; no source pixels are cropped.
     */
    public static function fittedJpegBytes(
        string $absolutePath,
        int $targetWidth = self::PUBLISHED_WIDTH,
        int $targetHeight = self::PUBLISHED_HEIGHT
    ): string {
        if ($targetWidth < 1 || $targetHeight < 1) {
            throw new RuntimeException('Published attendance image size is invalid.');
        }
        if (!is_file($absolutePath)) {
            throw new RuntimeException('Attendance image is not available.');
        }
        if (!function_exists('imagecreatefromjpeg') || !function_exists('imagecreatetruecolor') || !function_exists('imagejpeg')) {
            throw new RuntimeException('PHP GD with JPEG support is required.');
        }

        $info = @getimagesize($absolutePath);
        if (!$info || ($info['mime'] ?? '') !== 'image/jpeg') {
            throw new RuntimeException('Attendance image is not a JPEG.');
        }
        $source = @imagecreatefromjpeg($absolutePath);
        if (!$source) {
            throw new RuntimeException('Attendance image could not be read.');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        if ($width < 1 || $height < 1) {
            imagedestroy($source);
            throw new RuntimeException('Attendance image has no pixels.');
        }

        $canvas = self::containOnto($source, $targetWidth, $targetHeight);
        imagedestroy($source);

        ob_start();
        $saved = imagejpeg($canvas, null, 86);
        $bytes = ob_get_clean();
        imagedestroy($canvas);
        if (!$saved || !is_string($bytes) || strncmp($bytes, "\xFF\xD8\xFF", 3) !== 0) {
            throw new RuntimeException('Could not prepare the attendance image.');
        }

        return $bytes;
    }

    /**
     * @param resource|\GdImage $source
     * @return resource|\GdImage
     */
    private static function containOnto($source, int $targetWidth, int $targetHeight)
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min($targetWidth / $width, $targetHeight / $height);
        $outW = min($targetWidth, max(1, (int) round($width * $scale)));
        $outH = min($targetHeight, max(1, (int) round($height * $scale)));
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        if (!$canvas) {
            throw new RuntimeException('Could not allocate JPEG canvas.');
        }
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled(
            $canvas,
            $source,
            (int) floor(($targetWidth - $outW) / 2),
            (int) floor(($targetHeight - $outH) / 2),
            0,
            0,
            $outW,
            $outH,
            $width,
            $height
        );

        return $canvas;
    }

    public function deleteRelative(string $relativePath): void
    {
        try {
            $absolute = self::absolute($relativePath);
        } catch (\Throwable $e) {
            return;
        }
        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }

    /** @return array{bytes:string,mime:string} */
    private function decodeIncomingImage(string $source, int $maxBytes): array
    {
        $source = trim($source);
        if ($source === '') {
            throw new DomainException('Enrollment image is required for each sample.');
        }

        if (preg_match('#^data:(image/(jpeg|jpg|png|webp));base64,#i', $source, $m)) {
            $mime = strtolower($m[1]) === 'image/jpg' ? 'image/jpeg' : strtolower($m[1]);
            $encoded = substr($source, strlen($m[0]));
            $bytes = base64_decode($encoded, true);
            if ($bytes === false) {
                throw new DomainException('Invalid enrollment image encoding.');
            }
        } else {
            // Raw binary or bare base64.
            $bytes = base64_decode($source, true);
            if ($bytes === false) {
                $bytes = $source;
            }
            $info = @getimagesizefromstring($bytes);
            if (!$info || empty($info['mime'])) {
                throw new DomainException('Unsupported enrollment image payload.');
            }
            $mime = (string) $info['mime'];
        }

        if (!in_array($mime, array('image/jpeg', 'image/png', 'image/webp'), true)) {
            throw new DomainException('Enrollment images must be JPEG, PNG or WebP.');
        }
        if (strlen($bytes) <= 0 || strlen($bytes) > $maxBytes) {
            throw new DomainException('Each enrollment image must be at most ' . (int) ($maxBytes / 1024) . ' KB.');
        }
        return array('bytes' => $bytes, 'mime' => $mime);
    }

    /** @return resource|\GdImage */
    private function createImageResource(string $bytes, string $mime)
    {
        $resource = @imagecreatefromstring($bytes);
        if (!$resource) {
            throw new DomainException('Could not decode the enrollment image.');
        }
        return $resource;
    }
}
