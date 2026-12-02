<?php

namespace App\Services;

use App\Models\Harga;
use Illuminate\Support\Collection;

/**
 * Single source of truth for booking price calculation.
 *
 * Previously the tax (5000) and member-discount query were copy-pasted
 * inline in two separate places inside BookingController (new booking path
 * and reschedule path). Both now call this class instead.
 */
class PricingCalculator
{
    /**
     * Fixed admin fee charged once per booking, regardless of slot count.
     * Change this constant when the fee changes — no other file needs updating.
     */
    public const ADMIN_FEE = 5000;

    /**
     * Calculate the full price breakdown for a set of Jadwal slots.
     *
     * NOTE: $jadwals must have the 'harga' relation loaded.
     *
     * @param  Collection  $jadwals      Collection of Jadwal models (with 'harga' eager-loaded).
     * @param  string      $tipeBooking  'Reguler' | 'Member'
     * @return array{subtotal: float, discount: float, admin_fee: int, total: float, potongan_per_jam: float}
     */
    public static function calculate(Collection $jadwals, string $tipeBooking): array
    {
        // Fetch member discount — defaults to 0 if the DB row is ever missing,
        // so no silent wrong-amount is applied (the old code fell back to 15000).
        $potonganPerJam = (float) (Harga::where('blok_waktu', 'Potongan Member')->value('harga') ?? 0);

        $subtotal = (float) $jadwals->sum(fn($j) => $j->harga->harga);
        $discount = $tipeBooking === 'Member' ? ($jadwals->count() * $potonganPerJam) : 0.0;
        $adminFee = $jadwals->isNotEmpty() ? self::ADMIN_FEE : 0;
        $total    = $subtotal - $discount + $adminFee;

        return [
            'subtotal'         => $subtotal,
            'discount'         => $discount,
            'admin_fee'        => $adminFee,
            'total'            => $total,
            'potongan_per_jam' => $potonganPerJam,
        ];
    }

    /**
     * Recalculate total from DetailBooking records (uses harga_final — the price
     * locked at the time each slot was booked, not the current live price).
     *
     * Used during reschedule recalculation where some slots predate a price change.
     *
     * @param  Collection  $detailBookings  Collection of DetailBooking models.
     * @param  string      $tipeBooking     'Reguler' | 'Member'
     * @return array{subtotal: float, discount: float, admin_fee: int, total: float, potongan_per_jam: float}
     */
    public static function calculateFromDetails(Collection $detailBookings, string $tipeBooking): array
    {
        $potonganPerJam = (float) (Harga::where('blok_waktu', 'Potongan Member')->value('harga') ?? 0);

        $subtotal = (float) $detailBookings->sum('harga_final');
        $discount = $tipeBooking === 'Member' ? ($detailBookings->count() * $potonganPerJam) : 0.0;
        $adminFee = $detailBookings->isNotEmpty() ? self::ADMIN_FEE : 0;
        $total    = $subtotal - $discount + $adminFee;

        return [
            'subtotal'         => $subtotal,
            'discount'         => $discount,
            'admin_fee'        => $adminFee,
            'total'            => $total,
            'potongan_per_jam' => $potonganPerJam,
        ];
    }
}
