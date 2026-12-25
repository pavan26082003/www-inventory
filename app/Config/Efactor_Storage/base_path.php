<?php

/**
 * Base storage path for one owner grid.
 *
 * Resolves:
 *   C:\Program Files\Ampps\www\efactor_storage\{grid_id}
 *
 * grid_id must be the existing 20-character identity. This file does not invent one.
 * PHP 7.4 compatible.
 */

if (!function_exists('efactor_storage_web_root')) {
    /**
     * Absolute web root, no trailing slash.
     *
     * @return string
     */
    function efactor_storage_web_root()
    {
        if (defined('FCPATH') && (string) FCPATH !== '') {
            return rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, (string) FCPATH), DIRECTORY_SEPARATOR);
        }
        if (!empty($_SERVER['DOCUMENT_ROOT'])) {
            return rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, (string) $_SERVER['DOCUMENT_ROOT']), DIRECTORY_SEPARATOR);
        }

        // app/Config/Efactor_Storage -> web root
        return rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, dirname(__DIR__, 3)), DIRECTORY_SEPARATOR);
    }
}

if (!function_exists('efactor_storage_root')) {
    /**
     * Absolute efactor_storage root.
     * Example: C:\Program Files\Ampps\www\efactor_storage
     *
     * @return string
     */
    function efactor_storage_root()
    {
        $webRoot = efactor_storage_web_root();
        if ($webRoot === '') {
            return '';
        }

        return $webRoot . DIRECTORY_SEPARATOR . 'efactor_storage';
    }
}

if (!function_exists('efactor_storage_is_valid_grid_id')) {
    /**
     * @param mixed $gridId
     * @return bool
     */
    function efactor_storage_is_valid_grid_id($gridId)
    {
        return is_string($gridId) && preg_match('/^[A-Za-z0-9]{20}$/', $gridId) === 1;
    }
}

if (!function_exists('efactor_storage_base_relative')) {
    /**
     * Web-relative grid folder.
     * Example: efactor_storage/23C9409E7C5A08C57E7E
     *
     * @param string $gridId
     * @return string
     */
    function efactor_storage_base_relative($gridId)
    {
        $gridId = trim((string) $gridId);
        if (!efactor_storage_is_valid_grid_id($gridId)) {
            return '';
        }

        return 'efactor_storage/' . $gridId;
    }
}

if (!function_exists('efactor_storage_base_path')) {
    /**
     * Absolute folder for one grid.
     * Example: C:\Program Files\Ampps\www\efactor_storage\{grid_id}
     *
     * Creates the grid folder when $create is true and the folder is missing.
     * Reuses the folder when it already exists.
     *
     * @param string $gridId
     * @param bool $create
     * @return string Absolute path, or empty string when the grid id or path is invalid.
     */
    function efactor_storage_base_path($gridId, $create = false)
    {
        $gridId = trim((string) $gridId);
        if (!efactor_storage_is_valid_grid_id($gridId)) {
            return '';
        }

        $root = efactor_storage_root();
        if ($root === '') {
            return '';
        }

        $dir = $root . DIRECTORY_SEPARATOR . $gridId;
        if ($create && !efactor_storage_ensure_dir($dir)) {
            return '';
        }

        if (!efactor_storage_is_inside_root($dir)) {
            return '';
        }

        return $dir;
    }
}

if (!function_exists('efactor_storage_ensure_dir')) {
    /**
     * Create one directory under efactor_storage when it is missing.
     *
     * @param string $dir
     * @return bool
     */
    function efactor_storage_ensure_dir($dir)
    {
        $dir = rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, (string) $dir), DIRECTORY_SEPARATOR);
        if ($dir === '' || !efactor_storage_is_inside_root($dir)) {
            return false;
        }

        $root = efactor_storage_root();
        if ($root === '') {
            return false;
        }
        if (!is_dir($root) && !efactor_storage_prepare_dir($root)) {
            return false;
        }

        $relative = substr($dir, strlen($root));
        $relative = trim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $relative), DIRECTORY_SEPARATOR);
        $built = $root;
        if ($relative !== '') {
            foreach (explode(DIRECTORY_SEPARATOR, $relative) as $segment) {
                if ($segment === '' || $segment === '.' || $segment === '..') {
                    return false;
                }
                $built .= DIRECTORY_SEPARATOR . $segment;
                if (!efactor_storage_prepare_dir($built)) {
                    return false;
                }
            }
        }

        return is_dir($dir) && efactor_storage_is_inside_root($dir);
    }
}

if (!function_exists('efactor_storage_prepare_dir')) {
    /**
     * @param string $dir
     * @return bool
     */
    function efactor_storage_prepare_dir($dir)
    {
        if (is_dir($dir)) {
            return is_writable($dir) || @chmod($dir, 0775);
        }
        if (!@mkdir($dir, 0775, false) && !is_dir($dir)) {
            return false;
        }
        @chmod($dir, 0775);

        return is_dir($dir);
    }
}

if (!function_exists('efactor_storage_is_inside_root')) {
    /**
     * @param string $path
     * @return bool
     */
    function efactor_storage_is_inside_root($path)
    {
        $root = efactor_storage_root();
        if ($root === '' || (string) $path === '') {
            return false;
        }

        $rootReal = realpath($root);
        $rootNorm = strtolower(str_replace('\\', '/', $rootReal !== false ? $rootReal : $root));
        $pathReal = realpath($path);
        $pathNorm = strtolower(str_replace('\\', '/', $pathReal !== false ? $pathReal : $path));

        return $pathNorm === $rootNorm || strpos($pathNorm, $rootNorm . '/') === 0;
    }
}
