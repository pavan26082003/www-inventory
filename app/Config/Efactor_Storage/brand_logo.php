<?php

/**
 * Brand logo path resolver.
 *
 * Save and retrieve use efactor_storage_base_path(), then:
 *   {brand name}/Brand_Logo/brand_logo_{timestamp}.{ext}
 *
 * Database value is the relative path returned by this file, for example:
 *   Pavan/Brand_Logo/brand_logo_20261223_172200.png
 *
 * PHP 7.4 compatible.
 */

require_once __DIR__ . DIRECTORY_SEPARATOR . 'base_path.php';

if (!function_exists('efactor_brand_logo_folder_name')) {
    /**
     * Folder name taken from the brand name.
     *
     * @param string $brandName
     * @return string
     */
    function efactor_brand_logo_folder_name($brandName)
    {
        $brandName = trim((string) $brandName);
        $brandName = preg_replace('/\s+/u', ' ', $brandName);
        if (!is_string($brandName) || $brandName === '') {
            return '';
        }
        $brandName = str_replace(array('\\', '/', ':', '*', '?', '"', '<', '>', '|'), '', $brandName);
        $brandName = trim($brandName, " \t\n\r\0\x0B.");
        if ($brandName === '' || $brandName === '.' || $brandName === '..') {
            return '';
        }
        if (strlen($brandName) > 100) {
            $brandName = substr($brandName, 0, 100);
        }

        return $brandName;
    }
}

if (!function_exists('efactor_brand_logo_allowed_extension')) {
    /**
     * @param string $extension
     * @return string
     */
    function efactor_brand_logo_allowed_extension($extension)
    {
        $extension = strtolower(trim((string) $extension));
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }
        if (!in_array($extension, array('png', 'jpg', 'gif', 'webp', 'svg'), true)) {
            return '';
        }

        return $extension;
    }
}

if (!function_exists('efactor_brand_logo_relative_from_db')) {
    /**
     * Normalize the brands.brandlogo value to a path relative to the grid folder.
     *
     * @param string $dbPath
     * @return string
     */
    function efactor_brand_logo_relative_from_db($dbPath)
    {
        $dbPath = trim(str_replace('\\', '/', (string) $dbPath));
        if ($dbPath === '' || strpos($dbPath, '..') !== false) {
            return '';
        }
        if (preg_match('#^https?://#i', $dbPath)) {
            $urlPath = parse_url($dbPath, PHP_URL_PATH);
            $dbPath = is_string($urlPath) ? rawurldecode($urlPath) : '';
        }
        $dbPath = ltrim(str_replace('\\', '/', $dbPath), '/');
        if (strpos($dbPath, 'public/') === 0) {
            $dbPath = substr($dbPath, strlen('public/'));
        }

        if (preg_match('#(?:^|/)efactor_storage/[A-Za-z0-9]{20}/(.+/Brand_Logo/[^/]+\.[A-Za-z0-9]+)$#', $dbPath, $match)) {
            $dbPath = $match[1];
        }

        if (!preg_match('#^([^/]+)/Brand_Logo/([^/]+)\.([A-Za-z0-9]+)$#', $dbPath, $match)) {
            return '';
        }
        $folder = efactor_brand_logo_folder_name($match[1]);
        $file = $match[2];
        $extension = efactor_brand_logo_allowed_extension($match[3]);
        if ($folder === '' || $extension === '' || !preg_match('/^[A-Za-z0-9._-]+$/', $file)) {
            return '';
        }

        return $folder . '/Brand_Logo/' . $file . '.' . $extension;
    }
}

if (!function_exists('efactor_brand_logo_grid_from_db')) {
    /**
     * Read a grid id already present in a stored logo path. Does not invent one.
     *
     * @param string $dbPath
     * @return string
     */
    function efactor_brand_logo_grid_from_db($dbPath)
    {
        $dbPath = trim(str_replace('\\', '/', (string) $dbPath));
        if (preg_match('#(?:^|/)efactor_storage/([A-Za-z0-9]{20})/.+/Brand_Logo/[^/]+\.[A-Za-z0-9]+$#', $dbPath, $match)) {
            return $match[1];
        }

        return '';
    }
}

if (!function_exists('efactor_brand_logo_resolve')) {
    /**
     * Resolve the brand logo with the grid base path and the database relative path.
     *
     * @param string $dbPath
     * @param string $gridId
     * @param bool $create
     * @return array{grid_id:string,relative:string,web:string,absolute:string,exists:bool}
     */
    function efactor_brand_logo_resolve($dbPath, $gridId = '', $create = false)
    {
        $empty = array(
            'grid_id' => '',
            'relative' => '',
            'web' => '',
            'absolute' => '',
            'exists' => false,
        );

        $gridId = trim((string) $gridId);
        if ($gridId === '') {
            $gridId = efactor_brand_logo_grid_from_db($dbPath);
        }
        if (!efactor_storage_is_valid_grid_id($gridId)) {
            return $empty;
        }

        $relative = efactor_brand_logo_relative_from_db($dbPath);
        if ($relative === '') {
            return $empty;
        }

        $base = efactor_storage_base_path($gridId, $create);
        if ($base === '') {
            return $empty;
        }

        $absolute = $base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (!efactor_storage_is_inside_root($absolute)) {
            return $empty;
        }

        $webBase = efactor_storage_base_relative($gridId);
        return array(
            'grid_id' => $gridId,
            'relative' => $relative,
            'web' => $webBase !== '' ? ($webBase . '/' . $relative) : '',
            'absolute' => $absolute,
            'exists' => is_file($absolute),
        );
    }
}

if (!function_exists('efactor_brand_logo_retrieve')) {
    /**
     * Retrieve a stored brand logo from the database relative path.
     *
     * @param string $dbPath
     * @param string $gridId
     * @return array{grid_id:string,relative:string,web:string,absolute:string,exists:bool}
     */
    function efactor_brand_logo_retrieve($dbPath, $gridId = '')
    {
        $resolved = efactor_brand_logo_resolve($dbPath, $gridId, false);
        if (empty($resolved['exists'])) {
            $resolved['absolute'] = '';
            $resolved['web'] = '';
        }

        return $resolved;
    }
}

if (!function_exists('efactor_brand_logo_web_url_path')) {
    /**
     * URL-safe web path for a resolved logo.
     *
     * @param string $webPath
     * @return string
     */
    function efactor_brand_logo_web_url_path($webPath)
    {
        $webPath = trim(str_replace('\\', '/', (string) $webPath), '/');
        if ($webPath === '') {
            return '';
        }
        $parts = explode('/', $webPath);
        foreach ($parts as $index => $part) {
            $parts[$index] = rawurlencode($part);
        }

        return implode('/', $parts);
    }
}

if (!function_exists('efactor_brand_logo_save')) {
    /**
     * Save or replace a brand logo.
     * Uses the grid base path, then {brand name}/Brand_Logo.
     * The stored file name includes a timestamp.
     *
     * @param string $gridId
     * @param string $brandName
     * @param string $sourcePath
     * @param string $originalName
     * @param string $previousDbPath
     * @return string Relative path for brands.brandlogo, or empty string on failure.
     */
    function efactor_brand_logo_save($gridId, $brandName, $sourcePath, $originalName = '', $previousDbPath = '')
    {
        $gridId = trim((string) $gridId);
        $folder = efactor_brand_logo_folder_name($brandName);
        $sourcePath = (string) $sourcePath;
        if (!efactor_storage_is_valid_grid_id($gridId) || $folder === '' || $sourcePath === '' || !is_file($sourcePath)) {
            return '';
        }

        $extension = efactor_brand_logo_allowed_extension(pathinfo((string) $originalName, PATHINFO_EXTENSION));
        if ($extension === '') {
            $extension = efactor_brand_logo_allowed_extension(pathinfo($sourcePath, PATHINFO_EXTENSION));
        }
        if ($extension === '') {
            return '';
        }

        $base = efactor_storage_base_path($gridId, true);
        if ($base === '') {
            return '';
        }

        $brandDir = $base . DIRECTORY_SEPARATOR . $folder;
        $logoDir = $brandDir . DIRECTORY_SEPARATOR . 'Brand_Logo';
        if (!efactor_storage_ensure_dir($logoDir)) {
            return '';
        }

        $stamp = date('Ymd_His');
        $fileName = 'brand_logo_' . $stamp . '.' . $extension;
        $destination = $logoDir . DIRECTORY_SEPARATOR . $fileName;
        $suffix = 1;
        while (is_file($destination)) {
            $fileName = 'brand_logo_' . $stamp . '_' . $suffix . '.' . $extension;
            $destination = $logoDir . DIRECTORY_SEPARATOR . $fileName;
            $suffix++;
            if ($suffix > 50) {
                return '';
            }
        }

        $temporary = $logoDir . DIRECTORY_SEPARATOR . 'brand_logo.writing.' . $extension;
        $written = false;
        if (is_uploaded_file($sourcePath)) {
            $written = @move_uploaded_file($sourcePath, $temporary);
        }
        if (!$written) {
            $written = @copy($sourcePath, $temporary);
        }
        if (!$written || !is_file($temporary)) {
            @unlink($temporary);
            return '';
        }
        if (!@rename($temporary, $destination)) {
            $copied = @copy($temporary, $destination);
            @unlink($temporary);
            if (!$copied) {
                return '';
            }
        }
        @chmod($destination, 0644);
        if (!is_file($destination)) {
            return '';
        }

        if ($previousDbPath !== '') {
            efactor_brand_logo_delete($previousDbPath, $gridId, $destination);
        }

        return $folder . '/Brand_Logo/' . $fileName;
    }
}

if (!function_exists('efactor_brand_logo_delete')) {
    /**
     * Delete one stored brand logo file. Keeps an optional file that was just written.
     *
     * @param string $dbPath
     * @param string $gridId
     * @param string $keepAbsolute
     * @return bool
     */
    function efactor_brand_logo_delete($dbPath, $gridId = '', $keepAbsolute = '')
    {
        $resolved = efactor_brand_logo_resolve($dbPath, $gridId, false);
        if (empty($resolved['absolute']) || !is_file($resolved['absolute'])) {
            return false;
        }
        $keepReal = $keepAbsolute !== '' ? realpath($keepAbsolute) : false;
        $real = realpath($resolved['absolute']);
        if ($keepReal !== false && $real !== false && strcasecmp($real, $keepReal) === 0) {
            return false;
        }

        return @unlink($resolved['absolute']);
    }
}
