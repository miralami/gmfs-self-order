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
     * `note` says in words when the input was corrected, so a wrong date never turns
     * silently into another report.
     *
     * @return array{from: string, to: string, label: string, note: string|null, running: bool}
     */
    public static function fromRequest(Request $request): array
    {
        $from = self::parse($request->query('dari')) ?? BusinessDay::today()->startOfWeek();
        $to = self::parse($request->query('sampai')) ?? BusinessDay::today()->endOfWeek();
        $note = null;

        // Laravel turns an empty field into null, so ask whether the field was sent.
        if ($request->hasAny(['dari', 'sampai']) && (self::parse($request->query('dari')) === null || self::parse($request->query('sampai')) === null)) {
            [$from, $to] = [BusinessDay::today()->startOfWeek(), BusinessDay::today()->endOfWeek()];
            $note = 'Tanggal belum lengkap atau salah tulis, jadi yang tampil minggu ini.';
        } elseif ($to->lt($from)) {
            [$from, $to] = [$to, $from];
            $note = 'Tanggalnya terbalik, jadi kami tukar.';
        }

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'note' => $note,
            'running' => $to->gte(BusinessDay::today()) && $from->lte(BusinessDay::today()),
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
            'Minggu lalu dan ini' => ['dari' => BusinessDay::today()->subWeek()->startOfWeek()->toDateString(), 'sampai' => BusinessDay::today()->endOfWeek()->toDateString()],
            'Bulan ini' => ['dari' => BusinessDay::today()->startOfMonth()->toDateString(), 'sampai' => BusinessDay::today()->endOfMonth()->toDateString()],
        ];
    }

    private static function parse(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $value)->startOfDay();

            // 2026-02-31 would silently become 3 March.
            return $date->toDateString() === $value ? $date : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
