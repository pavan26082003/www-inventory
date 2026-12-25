<?php

namespace App\Services\Dms\Processing\Contracts;

/**
 * OCR provider contract.
 * PHP 7.4.33 compatible.
 */
interface DmsOcrProviderInterface
{
    /**
     * @param string $absolutePath
     * @param array  $options
     * @return array
     */
    public function recognize($absolutePath, array $options = array());

    /**
     * @return bool
     */
    public function isAvailable();
}
