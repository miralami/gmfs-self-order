<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Checkout
    |--------------------------------------------------------------------------
    |
    | How long a checkout can be paid. Midtrans QRIS defaults to 15 minutes, so
    | the application expires the checkout on the same clock.
    |
    */

    'checkout_ttl_minutes' => (int) env('CHECKOUT_TTL_MINUTES', 15),

    /*
    | Cash checkouts need time for the customer to walk to the cashier desk, so
    | they get their own window. 30 minutes is a provisional default until the
    | thesis decision K-19 sets the number after the field observation.
    */

    'cash_checkout_ttl_minutes' => (int) env('CASH_CHECKOUT_TTL_MINUTES', 30),

    /*
    | Tables that have a QR code. Provisional until the field observation counts
    | the real tables (PLAN P0-02).
    */

    'table_count' => (int) env('TABLE_COUNT', 40),

    /*
    | A tablet at the venue is shared. A cart left untouched this long is
    | emptied on the next visit, so the next customer starts clean.
    */

    'cart_idle_minutes' => (int) env('CART_IDLE_MINUTES', 15),

    /*
    | On such a shared screen (table typed on the start page, screen at least 700px
    | wide) the app asks "Masih memesan?" after this many quiet seconds and returns to
    | the start page 20 seconds later. 0 turns it off. Phones are never reset.
    */

    'shared_idle_seconds' => (int) env('SHARED_IDLE_SECONDS', 120),

    /*
    |--------------------------------------------------------------------------
    | Settlement split
    |--------------------------------------------------------------------------
    |
    | The operator keeps PLATFORM_FEE_PERCENT of every paid tenant order. The
    | tenant receives the remainder. The split is computed in whole rupiah and
    | stored on the tenant order when the payment is confirmed.
    |
    */

    'platform_fee_percent' => (int) env('PLATFORM_FEE_PERCENT', 20),

    /*
    | Hour (0 to 23, WIB) at which a recap day changes. GMFS stays open past
    | midnight, so 0 splits one night over two dates and 5 keeps it on one.
    | Provisional: ask the cashier supervisor when the POS closes its day.
    | Only the grouping per day changes; stored amounts do not.
    */

    'recap_day_start_hour' => (int) env('RECAP_DAY_START_HOUR', 0),

    /*
    | Mark staff menus that are not in the manuscript (Bab I to III) as "Fitur
    | tambahan". Turn it off for UAT, so respondents are not distracted by it.
    */

    'mark_additional_features' => (bool) env('MARK_ADDITIONAL_FEATURES', true),

    'order_code_prefix' => env('ORDER_CODE_PREFIX', 'GMFS'),

];
