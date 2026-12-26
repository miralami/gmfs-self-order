<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Reporting period from ?dari=YYYY-MM-DD&sampai=YYYY-MM-DD, defaulting to the
 * current week (Monday to Sunday), since bagi hasil is requested weekly. "Today"
 * is the recap day of BusinessDay, not always the calendar day.
 */
class Period
{
    /**
     * @return array{from: string, to: string, label: string}
     */
    public static function fromRequest(Request $request): array
    {
        $from = self::parse($request->query('dari')) ?? BusinessDay::today()->startOfWeek();
        $to = self::parse($request->query('sampai')) ?? BusinessDay::today()->endOfWeek();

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
            'Hari ini' => ['dari' => BusinessDay::today()->toDateString(), 'sampai' => BusinessDay::today()->toDateString()],
            'Minggu ini' => ['dari' => BusinessDay::today()->startOfWeek()->toDateString(), 'sampai' => BusinessDay::today()->endOfWeek()->toDateString()],
            'Minggu lalu' => ['dari' => BusinessDay::today()->subWeek()->startOfWeek()->toDateString(), 'sampai' => BusinessDay::today()->subWeek()->endOfWeek()->toDateString()],
            '2 minggu terakhir' => ['dari' => BusinessDay::today()->subWeek()->startOfWeek()->toDateString(), 'sampai' => BusinessDay::today()->endOfWeek()->toDateString()],
            'Bulan ini' => ['dari' => BusinessDay::today()->startOfMonth()->toDateString(), 'sampai' => BusinessDay::today()->endOfMonth()->toDateString()],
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
