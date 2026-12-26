<?php

namespace App\Support;

/**
 * Wording for "how many gerai". The manuscript counts 13 gerai plus the
 * manager's drinks bar (Batasan 1), so the bar is never counted as a gerai.
 */
class GeraiCount
{
    /**
     * @param  iterable<int, bool>  $revenueShareFlags  one flag per unit; false marks the manager's bar
     */
    public static function phrase(iterable $revenueShareFlags): string
    {
        [$gerai, $bar] = collect($revenueShareFlags)->partition(fn (bool $applies): bool => $applies);

        return match (true) {
            $bar->isEmpty() => $gerai->count().' gerai',
            $gerai->isEmpty() => 'bar minuman',
            default => $gerai->count().' gerai dan bar minuman',
        };
    }
}
