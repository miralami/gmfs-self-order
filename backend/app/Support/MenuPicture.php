<?php

namespace App\Support;

/**
 * Which line drawing stands in for a menu photo. The gerai have no photos in the
 * system, so a drawing is picked from the menu name, then from its category.
 */
class MenuPicture
{
    /** @var array<string, array<int, string>> first match wins */
    private const WORDS = [
        'burger' => ['burger'],
        'kebab' => ['kebab ', 'roti'],
        'sushi' => ['sushi', 'roll'],
        'sate' => ['sate', 'tusuk', 'shaokao'],
        'kukus' => ['siomay', 'hakau', 'dimsum', 'pempek', 'batagor'],
        'kentang' => ['kentang'],
        'tahu' => ['tahu', 'tempe'],
        'lontong' => ['lontong', 'ketupat'],
        'jamur' => ['jamur'],
        'martabak' => ['martabak'],
        'cangkir' => ['kopi', 'teh hangat', 'cokelat panas'],
        'botol' => ['mineral', 'botol'],
        'panci' => ['mala ', 'hotpot', 'suki', 'sup '],
        'gelas' => ['es ', 'jus', 'air ', 'teh', 'soda'],
        'mangkuk' => ['mie', 'bakmi', 'kwetiau', 'bakso', 'soto', 'seblak', 'mangkuk'],
        'steak' => ['steak', 'sapi lada'],
        'nasi' => ['nasi', 'kebuli', 'bubur'],
        'ayam' => ['ayam', 'geprek', 'chicken', 'bebek'],
    ];

    public static function for(string $name, ?string $category = null): string
    {
        $name = mb_strtolower($name).' ';

        foreach (self::WORDS as $picture => $words) {
            foreach ($words as $word) {
                if (str_contains($name, $word)) {
                    return $picture;
                }
            }
        }

        return match (mb_strtolower((string) $category)) {
            'minuman' => 'gelas',
            'camilan' => 'kentang',
            default => 'piring',
        };
    }
}
