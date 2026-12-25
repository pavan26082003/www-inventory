<?php

namespace App\Services\HRMS;

/**
 * Validate an expense receipt against its *original filename* and its actual
 * uploaded content. Never infer a trusted extension from client-sent MIME.
 *
 * Pure file validator, allowing CLI regression tests without a live CI4 app.
 * PHP 7.4 compatible.
 */
final class FieldExpenseProofValidator
{
    public static function validate(string $path, string $originalName): array
    {
        $name = basename(str_replace('\\', '/', $originalName));
        $name = substr($name, 0, 150);
        $extension = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
        $supported = array('jpg', 'jpeg', 'png', 'webp', 'pdf');
        if (!in_array($extension, $supported, true)) {
            return self::invalid('Only genuine JPG, PNG, WEBP or PDF receipts can be attached.');
        }
        if (!is_file($path) || !is_readable($path)) {
            return self::invalid('The selected receipt could not be read. Please select it again.');
        }
        $size = filesize($path);
        if ($size === false || $size <= 0 || $size > 10485760) {
            return self::invalid('Each receipt must be larger than 0 bytes and no more than 10 MB.');
        }

        $detected = 'application/octet-stream';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $detected = strtolower((string) finfo_file($finfo, $path));
                finfo_close($finfo);
            }
        }

        if ($extension === 'pdf') {
            $handle = fopen($path, 'rb');
            if (!$handle) return self::invalid('The selected PDF could not be read. Please select it again.');
            $header = fread($handle, 8);
            fseek($handle, -min($size, 4096), SEEK_END);
            $tail = stream_get_contents($handle);
            fclose($handle);
            // A renamed HTML page is not a PDF. Require PDF markers and an
            // expected PDF MIME (or generic binary for valid PDF generators).
            $looksLikePdf = strncmp((string) $header, '%PDF-', 5) === 0
                && strpos((string) $tail, '%%EOF') !== false;
            if (!$looksLikePdf) {
                return self::invalid('"' . $name . '" has a .pdf extension but is not a valid PDF. Open it and use Print → Save as PDF, or attach a photo of the bill instead.');
            }
            if (!in_array($detected, array('application/pdf', 'application/x-pdf', 'application/acrobat', 'application/vnd.adobe.pdf', 'application/octet-stream'), true)) {
                return self::invalid('"' . $name . '" could not be verified as a PDF. Export a genuine PDF or attach a JPG/PNG receipt.');
            }
            return array('success' => true, 'ext' => 'pdf', 'mime' => 'application/pdf');
        }

        // getimagesize reads the real image header; a renamed HTML/PDF file
        // or other forged image will not pass. No image decoding is required.
        $image = @getimagesize($path);
        $types = array('jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG,
            'png' => IMAGETYPE_PNG, 'webp' => IMAGETYPE_WEBP);
        $expectedMime = array('jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png', 'webp' => 'image/webp');
        if (!$image || (int) ($image[2] ?? 0) !== $types[$extension]) {
            return self::invalid('"' . $name . '" is not a valid ' . strtoupper($extension) . ' image. Please upload the original photo or export it in JPG/PNG format.');
        }
        if ($detected === 'image/pjpeg') $detected = 'image/jpeg';
        if ($detected !== $expectedMime[$extension]) {
            return self::invalid('"' . $name . '" is not recognized as a ' . strtoupper($extension) . ' image. Please export it again or choose another receipt.');
        }
        return array('success' => true, 'ext' => $extension, 'mime' => $expectedMime[$extension]);
    }

    private static function invalid(string $message): array
    {
        return array('success' => false, 'message' => $message);
    }
}
