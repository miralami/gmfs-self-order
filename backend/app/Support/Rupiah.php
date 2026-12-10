<?php

namespace App\Support;

/**
 * Display helper for whole-rupiah amounts, e.g. 12345 -> "Rp 12.345".
 */
class Rupiah
{
    public static function format(int|string|null $amount): string
    {
        return 'Rp '.number_format((int) $amount, 0, ',', '.');
    }
}
