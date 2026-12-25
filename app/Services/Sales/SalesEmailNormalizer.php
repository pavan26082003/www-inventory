<?php

namespace App\Services\Sales;

/**
 * Shared customer email cleanup for Sales outbound mail.
 * PHP 7.4 compatible.
 */
class SalesEmailNormalizer
{
    public static function normalize($value): string
    {
        $email = strtolower(trim((string) $value));
        if ($email === '') {
            return '';
        }

        // Common typing mistakes that silently deliver nowhere.
        $email = str_replace(
            array(
                '@gamil.', '@gmial.', '@gmaill.', '@gnail.', '@gmal.',
                '@hotmial.', '@yaho.', '@outlok.',
            ),
            array(
                '@gmail.', '@gmail.', '@gmail.', '@gmail.', '@gmail.',
                '@hotmail.', '@yahoo.', '@outlook.',
            ),
            $email
        );

        if (substr($email, -5) === '.come') {
            $email = substr($email, 0, -5) . '.com';
        }
        if (substr($email, -4) === '.con') {
            $email = substr($email, 0, -4) . '.com';
        }
        if (substr($email, -4) === '.cmo') {
            $email = substr($email, 0, -4) . '.com';
        }

        $email = preg_replace('/\s+/', '', $email);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return '';
        }
        return $email;
    }
}
