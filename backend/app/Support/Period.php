<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Reporting period from ?dari=YYYY-MM-DD&sampai=YYYY-MM-DD, defaulting to the
 * current week (Monday to Sunday), since bagi hasil is requested weekly.
 */
class Period
{
    /**
     * @return array{from: string, to: string, label: string}
     */
    public static function fromRequest(Request $request): array
    {
        $from = self::parse($request->query('dari')) ?? now()->startOfWeek();
        $to = self::parse($request->query('sampai')) ?? now()->endOfWeek();

        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'label' => $from->translatedFormat('j M Y').' sampai '.$to->translatedFormat('j M Y'),
        ];
    }

    /**
     * @return array<string, array{dari: string, sampai: string}>
     */
    public static function presets(): array
    {
        return [
            'Hari ini' => ['dari' => now()->toDateString(), 'sampai' => now()->toDateString()],
            'Minggu ini' => ['dari' => now()->startOfWeek()->toDateString(), 'sampai' => now()->endOfWeek()->toDateString()],
            'Minggu lalu' => ['dari' => now()->subWeek()->startOfWeek()->toDateString(), 'sampai' => now()->subWeek()->endOfWeek()->toDateString()],
            'Bulan ini' => ['dari' => now()->startOfMonth()->toDateString(), 'sampai' => now()->endOfMonth()->toDateString()],
        ];
    }

    private static function parse(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
