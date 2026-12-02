<?php

namespace App\Services;

use App\Models\Booking;
use Carbon\Carbon;

/**
 * Single source of truth for the H-2 cancellation penalty calculation.
 *
 * Previously this logic existed in two places with subtle differences:
 *   - BookingController::cancelBooking()
 *   - DashboardController::getActivityFeed()
 *
 * Both now delegate here to guarantee a consistent result.
 *
 * PREREQUISITE: The $booking instance must be loaded with:
 *   ->with(['detailBookings.jadwal', 'pembayaran'])
 */
class RefundCalculator
{
    /**
     * Calculate the refund amount when a booking is cancelled.
     *
     * Rules:
     *   - H-2 or closer, Bayar Setengah  → DP hangus (Rp 0 returned)
     *   - H-2 or closer, fully paid      → 50% returned
     *   - H-3 or earlier                 → 100% returned
     *   - No valid payments              → Rp 0 returned
     *
     * @param  Booking  $booking          Must have 'detailBookings.jadwal' and 'pembayaran' loaded.
     * @param  Carbon   $cancellationDate The date the cancellation is processed (typically now()).
     * @return array{uang_kembali: float, pesan: string}
     */
    public static function calculate(Booking $booking, Carbon $cancellationDate): array
    {
        $totalDibayar = (float) $booking->pembayaran
            ->where('status_pembayaran', 'Valid')
            ->sum('nominal_dibayar');

        if ($totalDibayar <= 0) {
            return ['uang_kembali' => 0.0, 'pesan' => ''];
        }

        $firstDetail = $booking->detailBookings
            ->sortBy(fn($d) => optional($d->jadwal)->tanggal)
            ->first();

        if (!$firstDetail || !$firstDetail->jadwal) {
            return ['uang_kembali' => 0.0, 'pesan' => ''];
        }

        $jadwalMulai = Carbon::parse($firstDetail->jadwal->tanggal)->startOfDay();
        $selisihHari = $cancellationDate->copy()->startOfDay()->diffInDays($jadwalMulai, false);

        if ($selisihHari <= 2) {
            if ($booking->status_booking === 'Bayar Setengah') {
                return [
                    'uang_kembali' => 0.0,
                    'pesan'        => 'Karena dibatalkan pada H-2, uang DP Anda hangus.',
                ];
            }

            $kembalian = $totalDibayar / 2;

            return [
                'uang_kembali' => $kembalian,
                'pesan'        => 'Karena dibatalkan pada H-2, pengembalian dana hanya 50% (Rp '
                                  . number_format($kembalian, 0, ',', '.') . ').',
            ];
        }

        return [
            'uang_kembali' => $totalDibayar,
            'pesan'        => 'Dibatalkan tepat waktu. Pengembalian dana penuh 100% (Rp '
                              . number_format($totalDibayar, 0, ',', '.') . ').',
        ];
    }
}
