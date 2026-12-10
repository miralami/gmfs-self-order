<?php

namespace App\Support;

/**
 * Indonesian labels for checkout and gerai order statuses shown in the UI.
 */
class OrderStatus
{
    /** @var array<string, string> */
    private const CHECKOUT = [
        'unpaid' => 'Menunggu pembayaran',
        'paid' => 'Lunas',
        'expired' => 'Kedaluwarsa',
        'cancelled' => 'Dibatalkan',
    ];

    /** @var array<string, string> */
    private const TENANT_ORDER = [
        'unpaid' => 'Menunggu pembayaran',
        'paid' => 'Lunas, menunggu diproses gerai',
        'queued' => 'Masuk antrean persiapan',
        'cancelled' => 'Dibatalkan',
    ];

    public static function checkout(string $status): string
    {
        return self::CHECKOUT[$status] ?? $status;
    }

    public static function tenantOrder(string $status): string
    {
        return self::TENANT_ORDER[$status] ?? $status;
    }
}
