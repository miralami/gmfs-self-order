<?php

namespace App\Support;

use App\Models\Checkout;
use Illuminate\Database\Eloquent\Builder;

/**
 * What staff type in the order search: "9" or "meja 9" is a table and matches that
 * table only; anything else is (part of) an order code. Matching a number against
 * codes too would put GMFS-3A5GB9 of table 23 above table 9 at the cashier.
 * The code may be the customer's or the one on a gerai's slip.
 */
class OrderSearch
{
    public static function table(string $search): ?int
    {
        if (! preg_match('/^\s*(meja\s*)?(\d{1,3})\s*$/i', $search, $match)) {
            return null;
        }

        // "277" is no table here, but it may be the start of a code.
        return $match[1] !== '' || (int) $match[2] <= (int) config('kiosk.table_count') ? (int) $match[2] : null;
    }

    public static function code(string $search): ?string
    {
        $code = strtoupper(trim($search));

        return $code === '' || self::table($search) !== null ? null : $code;
    }

    /**
     * @param  Builder<Checkout>  $query
     * @return Builder<Checkout>
     */
    public static function apply(Builder $query, string $search): Builder
    {
        $table = self::table($search);
        $code = self::code($search);

        return $query
            ->when($table !== null, fn (Builder $inner) => $inner->where('table_number', $table))
            ->when($code !== null, fn (Builder $inner) => $inner->where(function (Builder $either) use ($code): void {
                $like = '%'.addcslashes((string) $code, '%_\\').'%';
                $either->where('order_code', 'like', $like)
                    ->orWhereHas('tenantOrders', fn (Builder $order) => $order->where('public_code', 'like', $like));
            }));
    }
}
