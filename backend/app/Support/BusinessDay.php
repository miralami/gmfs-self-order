<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * One recap day of GMFS. The place opens at 17.00 and stays open past midnight,
 * so the day may change at a later hour than 00.00 (RECAP_DAY_START_HOUR). With
 * hour 5, a payment at 01.30 on the 20th counts for the night of the 19th.
 */
class BusinessDay
{
    public static function startHour(): int
    {
        $hour = (int) config('kiosk.recap_day_start_hour', 0);

        if ($hour < 0 || $hour > 23) {
            throw new InvalidArgumentException('RECAP_DAY_START_HOUR harus 0 sampai 23.');
        }

        return $hour;
    }

    /**
     * The recap day we are in now, at 00.00 so callers can add days or weeks.
     */
    public static function today(): Carbon
    {
        return Carbon::now()->subHours(self::startHour())->startOfDay();
    }

    /** First moment of the recap day. */
    public static function start(string $date): Carbon
    {
        return Carbon::parse($date)->startOfDay()->addHours(self::startHour());
    }

    /** First moment after the recap day; compare with "<". */
    public static function end(string $date): Carbon
    {
        return self::start(Carbon::parse($date)->addDay()->toDateString());
    }

    /**
     * Sentence for the pages, or null while the recap day is the calendar day.
     */
    public static function note(): ?string
    {
        $hour = self::startHour();

        if ($hour === 0) {
            return null;
        }

        $clock = sprintf('%02d.00', $hour);

        return "Satu hari dihitung dari pukul {$clock} sampai {$clock} WIB hari berikutnya.";
    }
}
