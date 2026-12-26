<?php

namespace App\Support;

/**
 * CSV for Excel with an Indonesian locale: semicolons and a UTF-8 BOM.
 */
class Csv
{
    public const BOM = "\xEF\xBB\xBF";

    /**
     * Prevent CSV formula injection: gerai and menu names are user input.
     */
    public static function safeCell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
