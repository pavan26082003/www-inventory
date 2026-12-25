<?php

namespace App\Services\HRMS\Recruitment;

/**
 * Offer-specific validation failure with a stable field-error contract.
 * PHP 7.4 compatible.
 */
class OfferValidationException extends \InvalidArgumentException
{
    /** @var array<string,string> */
    private $errors;

    /** @param array<string,string> $errors */
    public function __construct(array $errors, string $message = 'Please correct the highlighted fields.')
    {
        parent::__construct($message);
        $this->errors = $errors;
    }

    /** @return array<string,string> */
    public function errors(): array
    {
        return $this->errors;
    }
}
