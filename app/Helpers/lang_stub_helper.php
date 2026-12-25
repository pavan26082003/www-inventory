<?php

if (!function_exists('lang')) {
    function lang(string $line, array $args = [], string $locale = null)
    {
        if (!empty($args)) {
            return vsprintf($line, $args);
        }
        return $line;
    }
}
