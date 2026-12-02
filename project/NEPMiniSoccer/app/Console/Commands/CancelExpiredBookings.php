<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Jadwal;
use Illuminate\Console\Command;

/**
 * Artisan command yang menangani semua transisi status booking berbasis waktu.
 * Dijadwalkan setiap menit (lihat routes/console.php).
 *
 * Menggantikan pemanggilan Booking::updateStatusSelesai() secara langsung
 * di setiap HTTP request (mybooking, profile), yang menyebabkan overhead
 * query yang tidak perlu pada setiap kunjungan halaman.
 *
 * Transisi yang ditangani:
 *   1. Menunggu Pembayaran → Dibatalkan  (belum bayar, jadwal sudah lewat)
 *   2. Lunas / Confirmed  → Selesai      (sudah lunas, waktu main sudah berlalu)
 *   3. Bayar Setengah     → Dibatalkan   (tidak melunasi sebelum tenggat)
 *   4. Menunggu Verifikasi (expired)     → catat untuk diproses admin
 */
class CancelExpiredBookings extends Command
{
    protected $signature   = 'booking:cancel-expired';
    protected $description = 'Memproses semua transisi status booking berbasis waktu';

    public function handle(): void
    {
        // ─────────────────────────────────────────────────────────────────
        // 1. Menunggu Pembayaran → Dibatalkan
        //    Booking belum dibayar dan sudah melewati jadwal bermain.
        //    Menggunakan Booking::updateStatusSelesai() yang sudah ada.
        // ─────────────────────────────────────────────────────────────────
        Booking::updateStatusSelesai(); // tanpa userId → proses SEMUA user

        // ─────────────────────────────────────────────────────────────────
        // 2. Lunas / Confirmed → Selesai
        //    Sudah ditangani di dalam Booking::updateStatusSelesai() di atas.
        // ─────────────────────────────────────────────────────────────────

        // ─────────────────────────────────────────────────────────────────
        // 3. Menunggu Pembayaran (belum bayar) → Dibatalkan (15 menit)
        //    Untuk booking yang sudah lebih dari 15 menit tanpa pembayaran
        //    dan belum melewati waktu main (ditangani updateStatusSelesai).
        // ─────────────────────────────────────────────────────────────────
        $expiredUnpaid = Booking::with('detailBookings')
            ->where('status_booking', 'Menunggu Pembayaran')
            ->where('updated_at', '<=', now()->subMinutes(15))
            ->get();

        $jadwalIdsToFree = [];
        foreach ($expiredUnpaid as $booking) {
            $booking->update(['status_booking' => 'Dibatalkan']);
            foreach ($booking->detailBookings as $detail) {
                $jadwalIdsToFree[] = $detail->id_jadwal;
            }
        }

        // Batch-update: 1 query untuk semua jadwal, bukan N queries individual
        if (!empty($jadwalIdsToFree)) {
            Jadwal::whereIn('id_jadwal', $jadwalIdsToFree)->update(['status_jadwal' => 'Tersedia']);
        }

        // ─────────────────────────────────────────────────────────────────
        // 4. Bayar Setengah → Dibatalkan (tenggat pelunasan terlewat)
        // ─────────────────────────────────────────────────────────────────
        $halfPaidBookings = Booking::with(['detailBookings.jadwal.harga'])
            ->where('status_booking', 'Bayar Setengah')
            ->get();

        $canceledHalfPaidCount = 0;
        $jadwalIdsHalfPaid     = [];

        foreach ($halfPaidBookings as $booking) {
            $jadwals = $booking->detailBookings
                ->map(fn($d) => $d->jadwal)
                ->filter(fn($j) => $j && $j->harga)
                ->sortBy(function ($jadwal) {
                    $tgl = $jadwal->tanggal instanceof \Carbon\Carbon
                        ? $jadwal->tanggal->format('Y-m-d')
                        : substr($jadwal->tanggal, 0, 10);
                    return $tgl . ' ' . $jadwal->harga->jam_mulai;
                })->values();

            if ($jadwals->isEmpty()) {
                continue;
            }

            // Member: tenggat adalah jadwal ke-3 (index 2); Reguler: jadwal pertama (index 0)
            $deadlineIndex = ($booking->tipe_booking === 'Member') ? 2 : 0;
            if (!isset($jadwals[$deadlineIndex])) {
                $deadlineIndex = $jadwals->count() - 1;
            }

            $target   = $jadwals[$deadlineIndex];
            $tglStr   = $target->tanggal instanceof \Carbon\Carbon
                ? $target->tanggal->format('Y-m-d')
                : substr($target->tanggal, 0, 10);
            $deadline = \Carbon\Carbon::parse($tglStr . ' ' . $target->harga->jam_mulai);

            if (now()->greaterThanOrEqualTo($deadline)) {
                $booking->update(['status_booking' => 'Dibatalkan']);
                $canceledHalfPaidCount++;

                // Bebaskan hanya jadwal yang masih di masa depan
                foreach ($jadwals as $jadwal) {
                    $jTgl  = $jadwal->tanggal instanceof \Carbon\Carbon
                        ? $jadwal->tanggal->format('Y-m-d')
                        : substr($jadwal->tanggal, 0, 10);
                    $jTime = \Carbon\Carbon::parse($jTgl . ' ' . $jadwal->harga->jam_mulai);

                    if ($jTime->greaterThan(now())) {
                        $jadwalIdsHalfPaid[] = $jadwal->id_jadwal;
                    }
                }
            }
        }

        if (!empty($jadwalIdsHalfPaid)) {
            Jadwal::whereIn('id_jadwal', $jadwalIdsHalfPaid)->update(['status_jadwal' => 'Tersedia']);
        }

        // ─────────────────────────────────────────────────────────────────
        // 5. Menunggu Verifikasi (expired) — hanya log untuk admin
        // ─────────────────────────────────────────────────────────────────
        $expiredUnverifiedCount = Booking::with(['detailBookings.jadwal.harga'])
            ->where('status_booking', 'Menunggu Verifikasi')
            ->get()
            ->filter(fn($b) => $b->isPastPlayTime())
            ->count();

        $this->info(count($expiredUnpaid) . ' booking belum bayar berhasil dibatalkan.');
        $this->info($canceledHalfPaidCount . ' pesanan Bayar Setengah hangus dibatalkan.');
        $this->info($expiredUnverifiedCount . ' pesanan menunggu verifikasi sudah lewat waktu main.');
    }
}