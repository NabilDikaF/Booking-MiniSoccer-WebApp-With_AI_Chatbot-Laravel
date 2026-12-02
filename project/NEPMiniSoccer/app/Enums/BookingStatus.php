<?php

namespace App\Enums;

/**
 * Status values for the `booking.status_booking` column.
 * Use ->value when building Eloquent queries or comparing against raw strings.
 */
enum BookingStatus: string
{
    case MenungguPembayaran  = 'Menunggu Pembayaran';
    case MenungguVerifikasi  = 'Menunggu Verifikasi';
    case BayarSetengah       = 'Bayar Setengah';
    case Lunas               = 'Lunas';
    case Dibatalkan          = 'Dibatalkan';
    case Selesai             = 'Selesai';
    case Confirmed           = 'Confirmed';

    /** Statuses that still hold a slot on the schedule. */
    public static function activeStatuses(): array
    {
        return [
            self::MenungguPembayaran->value,
            self::MenungguVerifikasi->value,
            self::BayarSetengah->value,
            self::Lunas->value,
            self::Confirmed->value,
        ];
    }

    /** Statuses that allow a customer to cancel. */
    public static function cancellableStatuses(): array
    {
        return [
            self::MenungguPembayaran->value,
            self::MenungguVerifikasi->value,
            self::BayarSetengah->value,
            self::Lunas->value,
        ];
    }
}
