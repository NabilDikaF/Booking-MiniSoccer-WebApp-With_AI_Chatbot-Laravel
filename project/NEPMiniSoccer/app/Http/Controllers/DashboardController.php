<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Services\RefundCalculator;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private function getActivityFeed()
    {
        $bookings = \App\Models\Booking::with(['user', 'pembayaran', 'detailBookings.jadwal'])->orderBy('updated_at', 'desc')->take(50)->get();
        $pembayarans = \App\Models\Pembayaran::with('booking.user')->orderBy('updated_at', 'desc')->take(50)->get();
        
        $activities = collect();
        $lastRead = auth()->user()->last_activity_read_at;

        foreach ($bookings as $b) {
            $activities->push((object)[
                'id' => 'b_' . $b->id_booking,
                'tipe_notifikasi' => 'Booking Baru',
                'pesan' => "Pesanan baru (#{$b->id_booking}) dari " . ($b->user->name ?? 'Pengguna') . ".",
                'created_at' => $b->created_at,
                'is_urgent' => false,
                'is_read' => $lastRead ? $b->created_at <= $lastRead : false,
            ]);

            // Deteksi Reschedule: Jika detailBookings terbaru dibuat setelah booking awal
            if ($b->detailBookings->count() > 0) {
                $latestDetailTime = $b->detailBookings->max('created_at');
                if ($latestDetailTime && $latestDetailTime->diffInSeconds($b->created_at) > 10) {
                    $activities->push((object)[
                        'id' => 'brsch_' . $b->id_booking,
                        'tipe_notifikasi' => 'Perubahan Jadwal',
                        'pesan' => "Pelanggan " . ($b->user->name ?? 'Pengguna') . " telah mengubah jadwal untuk pesanan #{$b->id_booking}.",
                        'created_at' => $latestDetailTime,
                        'is_urgent' => false,
                        'is_read' => $lastRead ? $latestDetailTime <= $lastRead : false,
                    ]);
                }
            }

            // Hitung refund overpayment (Reschedule Turun Harga)
            if ($b->status_booking !== 'Dibatalkan') {
                $validPayments = $b->pembayaran->where('status_pembayaran', 'Valid');
                $totalDibayar = $validPayments->sum('nominal_dibayar');
                
                if ($totalDibayar > $b->total_tagihan) {
                    $uangKembali = $totalDibayar - $b->total_tagihan;
                    $namaPelanggan = $b->user->name ?? 'Pelanggan';
                    
                    // Gunakan waktu reschedule terbaru sebagai waktu notifikasi
                    $latestDetailTime = $b->detailBookings->max('created_at') ?? $b->updated_at;
                    
                    $activities->push((object)[
                        'id' => 'bover_' . $b->id_booking,
                        'id_booking' => $b->id_booking,
                        'uang_kembali' => $uangKembali,
                        'tipe_notifikasi' => 'Pengembalian Dana (Lebih Bayar)',
                        'pesan' => "Pesanan #{$b->id_booking} mengalami penurunan harga karena perubahan jadwal. Dana berlebih sebesar Rp " . number_format($uangKembali, 0, ',', '.') . " perlu dikembalikan kepada {$namaPelanggan}.",
                        'created_at' => $latestDetailTime,
                        'is_urgent' => true,
                        'is_read' => $lastRead ? $latestDetailTime <= $lastRead : false,
                    ]);
                }
            }

            if ($b->status_booking === 'Dibatalkan') {
                $activities->push((object)[
                    'id' => 'bc_' . $b->id_booking,
                    'tipe_notifikasi' => 'Booking Dibatalkan',
                    'pesan' => "Pesanan #{$b->id_booking} telah dibatalkan.",
                    'created_at' => $b->updated_at,
                    'is_urgent' => false,
                    'is_read' => $lastRead ? $b->updated_at <= $lastRead : false,
                ]);

                // Gunakan RefundCalculator — sumber kebenaran tunggal untuk logika penalti H-2
                // (booking sudah di-load dengan 'pembayaran' dan 'detailBookings.jadwal' di atas)
                $refund      = RefundCalculator::calculate($b, $b->updated_at->copy());
                $uangKembali = $refund['uang_kembali'];

                if ($uangKembali > 0) {
                    $namaPelanggan = $b->user->name ?? 'Pelanggan';
                    $activities->push((object)[
                        'id'              => 'brf_' . $b->id_booking,
                        'id_booking'      => $b->id_booking,
                        'uang_kembali'    => $uangKembali,
                        'tipe_notifikasi' => 'Pengembalian Dana',
                        'pesan'           => "Pesanan #{$b->id_booking} dibatalkan. Dana sebesar Rp "
                                            . number_format($uangKembali, 0, ',', '.')
                                            . " perlu dikembalikan kepada {$namaPelanggan}.",
                        'created_at'      => $b->updated_at,
                        'is_urgent'       => true,
                        'is_read'         => $lastRead ? $b->updated_at <= $lastRead : false,
                    ]);
                }
            }
        }

        foreach ($pembayarans as $p) {
            $activities->push((object)[
                'id' => 'p_' . $p->id_pembayaran,
                'tipe_notifikasi' => 'Pembayaran ' . $p->status_pembayaran,
                'pesan' => "Pembayaran " . $p->jenis_pembayaran . " untuk pesanan #{$p->id_booking} - " . $p->status_pembayaran . ".",
                'created_at' => $p->updated_at,
                'is_urgent' => false,
                'is_read' => $lastRead ? $p->updated_at <= $lastRead : false,
            ]);
        }

        return $activities->unique('id')->sortByDesc('created_at')->values();
    }

    /**
     * Menampilkan halaman utama admin dashboard.
     */
    public function dashboard()
    {
        // ── Analisis Jam Puncak (juga dipakai oleh AJAX chart filter) ──────
        $chartFilter = request('filter', 'seminggu');
        $startDate   = today();

        if ($chartFilter === 'hari_ini') {
            $startDate = today();
        } elseif ($chartFilter === 'seminggu') {
            $startDate = today()->subDays(6);
        } elseif ($chartFilter === 'sebulan') {
            $startDate = today()->subDays(29);
        }

        $peakHoursData = \App\Models\DetailBooking::with('jadwal.harga')
            ->whereHas('booking', fn($q) => $q->where('status_booking', '!=', 'Dibatalkan'))
            ->whereHas('jadwal', fn($q) => $q->whereBetween('tanggal', [$startDate, today()]))
            ->get()
            ->groupBy(fn($item) => substr($item->jadwal->harga->jam_mulai, 0, 5))
            ->map(fn($group) => $group->count());

        $labels = [];
        $data   = [];
        for ($i = 6; $i <= 23; $i++) {
            $jam      = str_pad($i, 2, '0', STR_PAD_LEFT) . ':00';
            $labels[] = $jam;
            $data[]   = $peakHoursData->get($jam, 0);
        }

        // AJAX chart request: return early — do NOT compute the expensive activity feed
        if (request()->ajax()) {
            return response()->json(['labels' => $labels, 'data' => $data]);
        }

        // ── Full page load: compute all dashboard data ────────────────────
        $allActivities    = $this->getActivityFeed();
        $recentActivities = $allActivities->take(20);

        // Pembayaran Menunggu Verifikasi yang jadwal mainnya sudah lewat
        $expiredVerifications = \App\Models\Pembayaran::with(['booking.detailBookings.jadwal.harga', 'booking.user'])
            ->where('status_pembayaran', 'Menunggu Verifikasi')
            ->whereHas('booking', fn($q) => $q->where('status_booking', '!=', 'Dibatalkan'))
            ->get()
            ->filter(fn($p) => $p->booking && $p->booking->isPastPlayTime());

        // Total Pendapatan 7 hari terakhir (hanya booking tidak dibatalkan)
        $totalPendapatan = \App\Models\Pembayaran::where('status_pembayaran', 'Valid')
            ->where('created_at', '>=', now()->subDays(7))
            ->whereHas('booking', fn($q) => $q->where('status_booking', '!=', 'Dibatalkan'))
            ->sum('nominal_dibayar');

        // Jumlah pembayaran aktif yang menunggu verifikasi
        $pesananMenungguVerifikasi = \App\Models\Pembayaran::where('status_pembayaran', 'Menunggu Verifikasi')
            ->whereHas('booking', function ($q) {
                $q->where('status_booking', '!=', 'Dibatalkan');
                $q->whereHas('detailBookings.jadwal', fn($qJ) => $qJ->whereDate('tanggal', '>=', today()));
            })->count();

        // Jumlah slot booking hari ini yang sudah lunas
        $jadwalHariIni = \App\Models\DetailBooking::whereHas('jadwal', fn($q) => $q->whereDate('tanggal', today()))
            ->whereHas('booking', fn($q) => $q->whereIn('status_booking', ['Lunas', 'Selesai']))
            ->count();

        return view('admin-dashboard', [
            'allNotifications'          => $allActivities,
            'recentNotifications'       => $recentActivities,
            'expiredVerifications'      => $expiredVerifications,
            'totalPendapatan'           => $totalPendapatan,
            'pesananMenungguVerifikasi' => $pesananMenungguVerifikasi,
            'jadwalHariIni'             => $jadwalHariIni,
            'labels'                    => $labels,
            'data'                      => $data,
        ]);
    }

    /**
     * Menandai notifikasi sebagai sudah dibaca.
     */
    public function markActivityRead(Request $request)
    {
        try {
            auth()->user()->update(['last_activity_read_at' => now()]);
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Mencatat refund ke database setelah admin mengembalikan uang ke pelanggan.
     *
     * Validasi bisnis:
     *   1. nominal_refund harus positif.
     *   2. Booking harus benar-benar memiliki kelebihan pembayaran.
     *   3. Refund untuk booking ini belum pernah diproses sebelumnya.
     */
    public function processRefund(Request $request, $id_booking)
    {
        $request->validate([
            'nominal_refund' => ['required', 'numeric', 'min:1'],
        ]);

        $booking = \App\Models\Booking::with('pembayaran')->where('id_booking', $id_booking)->firstOrFail();

        // Cek apakah sudah ada refund sebelumnya untuk booking ini
        $alreadyRefunded = $booking->pembayaran->where('jenis_pembayaran', 'Refund')->isNotEmpty();
        if ($alreadyRefunded) {
            return back()->with('error', 'Refund untuk pesanan ini sudah pernah diproses sebelumnya.');
        }

        // Hitung kelebihan bayar aktual — cap agar admin tidak bisa input angka sembarang
        $totalValid   = (float) $booking->pembayaran->where('status_pembayaran', 'Valid')->sum('nominal_dibayar');
        $maxRefund    = max(0, $totalValid - $booking->total_tagihan);
        $uangKembali  = min((float) $request->nominal_refund, $maxRefund);

        if ($uangKembali <= 0) {
            return back()->with('error', 'Tidak ada kelebihan pembayaran yang perlu dikembalikan untuk pesanan ini.');
        }

        \App\Models\Pembayaran::create([
            'id_booking'        => $id_booking,
            'jenis_pembayaran'  => 'Refund',
            'nominal_dibayar'   => -$uangKembali, // negatif agar tidak menambah total pemasukan
            'sisa_tagihan'      => 0,
            'bukti_transfer'    => 'Refund via Admin',
            'status_pembayaran' => 'Valid',
            'catatan_admin'     => 'Refund berhasil diproses oleh sistem admin',
        ]);

        return back()->with('success', 'Refund sebesar Rp ' . number_format($uangKembali, 0, ',', '.') . ' berhasil dicatat.');
    }
}
