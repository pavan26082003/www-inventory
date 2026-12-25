<?php

namespace App\Services\Finance;

/**
 * Decimal money as strings. No floating-point arithmetic.
 * PHP 7.4 compatible. Requires bcmath.
 */
class Money
{
    public static function norm($value)
    {
        self::requireBc();
        $raw = trim((string) $value);
        if ($raw === '' || $raw === '-' || $raw === '+') {
            return '0.00';
        }
        $neg = false;
        if ($raw[0] === '-') {
            $neg = true;
            $raw = substr($raw, 1);
        } elseif ($raw[0] === '+') {
            $raw = substr($raw, 1);
        }
        if (!preg_match('/^\d+(\.\d+)?$/', $raw)) {
            throw new FinanceException('Amount is not a decimal value.');
        }
        $scaled = bcadd($raw, '0', 6);
        $rounded = self::roundHalfUp($scaled, 2);
        if ($neg && bccomp($rounded, '0.00', 2) !== 0) {
            return '-' . $rounded;
        }
        return $rounded;
    }

    public static function add($a, $b)
    {
        return self::norm(bcadd(self::norm($a), self::norm($b), 4));
    }

    public static function sub($a, $b)
    {
        return self::norm(bcsub(self::norm($a), self::norm($b), 4));
    }

    public static function mul($a, $b, $scale = 2)
    {
        self::requireBc();
        $product = bcmul(self::norm($a), self::plain($b), 6);
        return self::signedRound($product, (int) $scale);
    }

    public static function percent($amount, $percent)
    {
        self::requireBc();
        $product = bcmul(self::norm($amount), self::plain($percent), 6);
        $divided = bcdiv($product, '100', 6);
        return self::signedRound($divided, 2);
    }

    public static function div($amount, $divisor)
    {
        self::requireBc();
        $divisor = self::plain($divisor);
        if (bccomp($divisor, '0', 6) === 0) {
            throw new FinanceException('Cannot divide a money amount by zero.');
        }
        return self::signedRound(bcdiv(self::norm($amount), $divisor, 6), 2);
    }

    public static function cmp($a, $b)
    {
        self::requireBc();
        return bccomp(self::norm($a), self::norm($b), 2);
    }

    public static function isZero($a)
    {
        return self::cmp($a, '0') === 0;
    }

    public static function isPositive($a)
    {
        return self::cmp($a, '0') > 0;
    }

    public static function abs($a)
    {
        $n = self::norm($a);
        return $n[0] === '-' ? substr($n, 1) : $n;
    }

    public static function minZero($a)
    {
        return self::cmp($a, '0') < 0 ? '0.00' : self::norm($a);
    }

    private static function plain($value)
    {
        $raw = trim((string) $value);
        if ($raw === '' || !preg_match('/^-?\d+(\.\d+)?$/', $raw)) {
            throw new FinanceException('Numeric value is invalid.');
        }
        return $raw;
    }

    private static function signedRound($value, $scale)
    {
        $neg = bccomp($value, '0', 6) < 0;
        $abs = $neg ? bcmul($value, '-1', 6) : $value;
        $rounded = self::roundHalfUp($abs, $scale);
        if ($neg && bccomp($rounded, '0', $scale) !== 0) {
            return '-' . $rounded;
        }
        return $rounded;
    }

    private static function roundHalfUp($positive, $scale)
    {
        $factor = bcpow('10', (string) ($scale + 1));
        $shifted = bcmul($positive, $factor, 0);
        $last = (int) bcmod($shifted, '10');
        $base = bcdiv($shifted, '10', 0);
        if ($last >= 5) {
            $base = bcadd($base, '1', 0);
        }
        $insert = str_pad($base, $scale + 1, '0', STR_PAD_LEFT);
        $whole = substr($insert, 0, -$scale);
        $frac = substr($insert, -$scale);
        if ($whole === '') {
            $whole = '0';
        }
        return $whole . '.' . $frac;
    }

    private static function requireBc()
    {
        if (!function_exists('bcadd')) {
            throw new FinanceException('The bcmath extension is required for Finance amounts.', 500);
        }
    }
}
