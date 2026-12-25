<?php

namespace App\Services\Dms\Processing\Contracts;

/**
 * Text extraction provider contract.
 * PHP 7.4.33 compatible.
 */
interface DmsTextExtractorInterface
{
    /**
     * @param string $absolutePath
     * @param string $mimeType
     * @param string $extension
     * @param array  $options
     * @return array
     */
    public function extract($absolutePath, $mimeType, $extension, array $options = array());
}
