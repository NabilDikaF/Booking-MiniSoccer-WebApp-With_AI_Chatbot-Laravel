<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\DetailBooking;
use App\Models\Jadwal;
use App\Services\PricingCalculator;
use App\Services\RefundCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    /**
     * Menampilkan form / halaman untuk memilih jadwal.
     */
    public function booking(Request $request)
    {
        $requestedDate = $request->query('date');
        $startDate     = now()->toDateString();

        if ($requestedDate) {
            try {
                $parsedDate = \Carbon\Carbon::parse($requestedDate);
                if ($parsedDate->isToday() || $parsedDate->isFuture()) {
                    $startDate = $parsedDate->toDateString();
                }
            } catch (\Exception $e) {
                // fallback to today if invalid
            }
        }

        $endDateGen = \Carbon\Carbon::parse($startDate)->addDays(3)->toDateString();

        $jadwals = Jadwal::with('harga')
            ->whereBetween('tanggal', [$startDate, $endDateGen])
            ->orderBy('tanggal', 'asc')
            ->get();

        return view('bookingpage', compact('jadwals', 'startDate'));
    }

    // =========================================================================
    // BOOKING STORE — thin dispatcher (was a 306-line God Method)
    // =========================================================================

    /**
     * Memproses data pesanan yang dikirim dari form.
     * Bertindak sebagai dispatcher: mendelegasikan ke alur reschedule atau booking baru.
     */
    public function store_booking(Request $request): RedirectResponse
    {
        $rules = [
            'id_jadwal'    => ['required', 'array'],
            'id_jadwal.*'  => ['exists:jadwal,id_jadwal'],
            'tipe_booking' => ['required', 'in:Reguler,Member'],
        ];

        // Nama tim hanya wajib untuk booking baru, bukan reschedule
        if (!session()->has('reschedule_booking_id')) {
            $rules['nama_tim'] = ['required', 'string', 'max:255'];
        }

        $request->validate($rules, [
            'nama_tim.required' => 'Nama tim wajib diisi.',
        ]);

        return session()->has('reschedule_booking_id')
            ? $this->processReschedule($request)
            : $this->processNewBooking($request);
    }

    // =========================================================================
    // PRIVATE: Alur Booking Baru
    // =========================================================================

    /**
     * Membuat booking reguler atau member baru.
     */
    private function processNewBooking(Request $request): RedirectResponse
    {
        $tipeBooking      = $request->tipe_booking;
        $uniqueDatesCount = Jadwal::whereIn('id_jadwal', $request->id_jadwal)
            ->distinct()
            ->count('tanggal');

        if ($tipeBooking === 'Member' && $uniqueDatesCount < 4) {
            return back()
                ->with('error', 'Validasi Gagal (Keamanan): Tipe pesanan Member wajib memilih jadwal di minimal 4 hari yang berbeda.')
                ->withInput();
        }

        if ($tipeBooking === 'Reguler' && $uniqueDatesCount > 1) {
            return back()
                ->with('error', 'Validasi Gagal (Keamanan): Pesanan Reguler hanya dapat memilih jadwal pada maksimal 1 hari yang sama.')
                ->withInput();
        }

        DB::beginTransaction();

        try {
            $jadwalTerpilih = Jadwal::with('harga')
                ->whereIn('id_jadwal', $request->id_jadwal)
                ->lockForUpdate()
                ->get();

            $this->assertJadwalsAvailable($jadwalTerpilih);

            // PricingCalculator is now the single source of truth for tax + discount
            $pricing = PricingCalculator::calculate($jadwalTerpilih, $tipeBooking);

            $booking = Booking::create([
                'id_user'        => Auth::id(),
                'tipe_booking'   => $tipeBooking,
                'nama_tim'       => $request->nama_tim,
                'status_booking' => 'Menunggu Pembayaran',
                'total_tagihan'  => $pricing['total'],
            ]);

            foreach ($jadwalTerpilih as $jadwal) {
                DetailBooking::create([
                    'id_booking'  => $booking->id_booking,
                    'id_jadwal'   => $jadwal->id_jadwal,
                    'harga_final' => $jadwal->harga->harga,
                ]);
                $jadwal->update(['status_jadwal' => 'Pending']);
            }

            DB::commit();

            return redirect()->route('mybooking')
                ->with('success', 'Booking berhasil dibuat! Silakan lakukan pembayaran.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    // =========================================================================
    // PRIVATE: Alur Reschedule
    // =========================================================================

    /**
     * Mengganti jadwal pada booking yang sudah ada.
     */
    private function processReschedule(Request $request): RedirectResponse
    {
        $rescheduleBookingId = session('reschedule_booking_id');
        $jadwalYangDiubah    = session('reschedule_jadwal_ids', []);

        // Fetch once — was fetched twice in the original God Method
        $oldBooking = Booking::with(['detailBookings', 'pembayaran'])
            ->where('id_booking', $rescheduleBookingId)
            ->where('id_user', Auth::id())
            ->first();

        if (!$oldBooking) {
            session()->forget(['reschedule_booking_id', 'reschedule_jadwal_ids']);
            return redirect()->route('mybooking')
                ->with('error', 'Sesi reschedule tidak valid atau telah kedaluwarsa.');
        }

        // Tipe booking SELALU mengikuti booking asli, bukan input form
        $tipeBooking           = $oldBooking->tipe_booking;
        $jadwalBaruYangDipilih = $request->input('id_jadwal');

        if (!$jadwalBaruYangDipilih || !is_array($jadwalBaruYangDipilih)) {
            return back()->with('error', 'Silakan pilih jadwal pengganti.');
        }

        $uniqueDatesBaru = Jadwal::whereIn('id_jadwal', $jadwalBaruYangDipilih)->distinct()->count('tanggal');
        $uniqueDatesLama = Jadwal::whereIn('id_jadwal', $jadwalYangDiubah)->distinct()->count('tanggal');

        if ($uniqueDatesBaru !== $uniqueDatesLama) {
            return back()->with(
                'error',
                'Jumlah HARI jadwal pengganti harus sama dengan jumlah HARI jadwal yang Anda ubah (' . $uniqueDatesLama . ' hari).'
            );
        }

        DB::beginTransaction();

        try {
            $jadwalTerpilih = Jadwal::with('harga')
                ->whereIn('id_jadwal', $jadwalBaruYangDipilih)
                ->lockForUpdate()
                ->get();

            $this->assertJadwalsAvailable($jadwalTerpilih);

            // Lepaskan jadwal lama yang dipilih untuk diubah
            Jadwal::whereIn('id_jadwal', $jadwalYangDiubah)->update(['status_jadwal' => 'Tersedia']);
            DetailBooking::where('id_booking', $oldBooking->id_booking)
                ->whereIn('id_jadwal', $jadwalYangDiubah)
                ->delete();

            // Masukkan jadwal baru (status awal: Pending sampai pembayaran terkonfirmasi)
            foreach ($jadwalTerpilih as $jadwal) {
                DetailBooking::create([
                    'id_booking'  => $oldBooking->id_booking,
                    'id_jadwal'   => $jadwal->id_jadwal,
                    'harga_final' => $jadwal->harga->harga,
                ]);
                $jadwal->update(['status_jadwal' => 'Pending']);
            }

            // Hitung ulang total dari semua detail yang ada (menggunakan harga_final yang terkunci)
            $semuaDetail     = DetailBooking::where('id_booking', $oldBooking->id_booking)->get();
            $pricing         = PricingCalculator::calculateFromDetails($semuaDetail, $tipeBooking);
            $newTotalTagihan = $pricing['total'];

            $pesan = $this->applyRescheduleOutcome($oldBooking, $jadwalTerpilih, $newTotalTagihan);

            DB::commit();

            session()->forget(['reschedule_booking_id', 'reschedule_jadwal_ids']);

            return redirect()->route('mybooking')->with('success', $pesan);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Memperbarui status booking dan menentukan pesan konfirmasi reschedule.
     * Dipanggil di dalam transaksi DB yang aktif.
     *
     * @param  Booking     $oldBooking
     * @param  Collection  $jadwalTerpilih  Jadwal baru yang terpilih.
     * @param  float       $newTotalTagihan Total tagihan baru yang sudah dihitung.
     * @return string      Pesan sukses untuk ditampilkan ke pelanggan.
     */
    private function applyRescheduleOutcome(Booking $oldBooking, Collection $jadwalTerpilih, float $newTotalTagihan): string
    {
        // Kasus 1: Belum ada pembayaran sama sekali
        if ($oldBooking->status_booking === 'Menunggu Pembayaran') {
            $oldBooking->update(['total_tagihan' => $newTotalTagihan]);
            return 'Ubah Jadwal berhasil diproses! Total tagihan Anda telah diperbarui. Silakan lakukan pembayaran.';
        }

        // Kasus 2: Sudah pernah ada pembayaran (DP / Lunas / Menunggu Verifikasi)
        $totalDibayarDanPending = (float) $oldBooking->pembayaran
            ->whereIn('status_pembayaran', ['Valid', 'Menunggu Verifikasi'])
            ->sum('nominal_dibayar');

        $requiredToLock = ($oldBooking->status_booking === 'Bayar Setengah')
            ? ($newTotalTagihan / 2)
            : $newTotalTagihan;

        if ($totalDibayarDanPending < $requiredToLock) {
            // Kekurangan bayar — kembalikan ke status Menunggu Pembayaran
            $oldBooking->update([
                'total_tagihan'  => $newTotalTagihan,
                'status_booking' => 'Menunggu Pembayaran',
            ]);
            return 'Ubah Jadwal berhasil! Jadwal pengganti Anda memiliki harga yang lebih besar. Silakan lakukan pembayaran kekurangannya.';
        }

        // Uang cukup — kunci jadwal baru secara permanen
        Jadwal::whereIn('id_jadwal', $jadwalTerpilih->pluck('id_jadwal'))
            ->update(['status_jadwal' => 'Terbooking']);

        $oldBooking->update(['total_tagihan' => $newTotalTagihan]);

        $totalValid = (float) $oldBooking->pembayaran
            ->where('status_pembayaran', 'Valid')
            ->sum('nominal_dibayar');

        if ($totalValid > $newTotalTagihan) {
            $uangKembali = $totalValid - $newTotalTagihan;
            return 'Ubah Jadwal berhasil! Jadwal pengganti Anda lebih murah. Uang berlebih sebesar Rp '
                . number_format($uangKembali, 0, ',', '.')
                . ' akan dikembalikan oleh pihak admin.';
        }

        if ($oldBooking->status_booking === 'Lunas') {
            return 'Ubah Jadwal berhasil diproses! Jadwal Anda telah diperbarui tanpa tambahan biaya.';
        }

        return 'Ubah Jadwal berhasil diproses! Jadwal Anda telah diperbarui.';
    }

    // =========================================================================
    // PRIVATE: Shared Guard
    // =========================================================================

    /**
     * Memvalidasi ketersediaan dan kevalidan setiap jadwal yang dipilih.
     * Melempar Exception jika ada jadwal yang tidak valid, sehingga transaksi bisa di-rollback.
     *
     * @param  Collection  $jadwals  Jadwal models dengan 'harga' eager-loaded.
     * @throws \Exception
     */
    private function assertJadwalsAvailable(Collection $jadwals): void
    {
        foreach ($jadwals as $jadwal) {
            if ($jadwal->status_jadwal !== 'Tersedia') {
                throw new \Exception("Maaf, lapangan pada tanggal {$jadwal->tanggal} baru saja dipesan orang lain.");
            }

            if (!$jadwal->harga->is_active) {
                throw new \Exception("Maaf, lapangan pada tanggal {$jadwal->tanggal} saat ini sedang ditutup/maintenance.");
            }

            $tanggalStr = $jadwal->tanggal instanceof \Carbon\Carbon
                ? $jadwal->tanggal->format('Y-m-d')
                : substr($jadwal->tanggal, 0, 10);

            $jadwalTime = \Carbon\Carbon::parse($tanggalStr . ' ' . $jadwal->harga->jam_mulai);

            if ($jadwalTime->isPast()) {
                $tglHanya = \Carbon\Carbon::parse($tanggalStr)->translatedFormat('d M Y');
                throw new \Exception("Maaf, jadwal pada {$tglHanya} jam {$jadwal->harga->jam_mulai} sudah lewat waktu.");
            }
        }
    }

    // =========================================================================
    // PUBLIC: Mybooking, Cancel, Reschedule Init
    // =========================================================================

    /**
     * Menampilkan daftar pesanan milik pelanggan yang sedang login.
     */
    public function mybooking()
    {
        // Status transitions (Lunas → Selesai, expired auto-cancel) are handled
        // by the 'booking:cancel-expired' scheduled command (every minute).
        $bookings = Booking::with(['detailBookings.jadwal.harga', 'pembayaranTerakhir'])
            ->where('id_user', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get();

        return view('statusbooking', compact('bookings'));
    }

    /**
     * Memproses Pembatalan (Cancel) oleh Pelanggan.
     */
    public function cancelBooking(Request $request, $id_booking): RedirectResponse
    {
        // Eager-load 'pembayaran' so RefundCalculator can use it without extra queries
        $booking = Booking::with(['detailBookings.jadwal', 'pembayaran'])
            ->where('id_booking', $id_booking)
            ->where('id_user', Auth::id())
            ->firstOrFail();

        $allowedStatuses = ['Menunggu Pembayaran', 'Menunggu Verifikasi', 'Bayar Setengah', 'Lunas'];
        if (!in_array($booking->status_booking, $allowedStatuses)) {
            return back()->with('error', 'Pesanan dengan status "' . $booking->status_booking . '" tidak dapat dibatalkan.');
        }

        // Single source of truth: RefundCalculator handles H-2 penalty logic
        $refund      = RefundCalculator::calculate($booking, now());
        $uangKembali = $refund['uang_kembali'];
        $pesanRefund = $refund['pesan'];

        DB::beginTransaction();
        try {
            $booking->update(['status_booking' => 'Dibatalkan']);

            // Batch-update jadwals in one query instead of N individual queries
            $jadwalIds = $booking->detailBookings->pluck('id_jadwal')->filter();
            Jadwal::whereIn('id_jadwal', $jadwalIds)->update(['status_jadwal' => 'Tersedia']);

            // Otomatis tolak pembayaran yang masih menggantung
            \App\Models\Pembayaran::where('id_booking', $booking->id_booking)
                ->where('status_pembayaran', 'Menunggu Verifikasi')
                ->update([
                    'status_pembayaran' => 'Ditolak',
                    'catatan_admin'     => 'Otomatis ditolak sistem karena pesanan dibatalkan pelanggan.',
                ]);

            DB::commit();

            $successMsg = 'Booking berhasil dibatalkan.';
            if ($pesanRefund) {
                $successMsg .= ' ' . $pesanRefund;
            }

            return back()->with('success', $successMsg);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan pesanan: ' . $e->getMessage());
        }
    }

    /**
     * Memproses Perubahan Jadwal (Reschedule) - Tahap Inisiasi.
     * Hanya menyimpan ID ke session lalu mengarahkan ke halaman pemilihan jadwal.
     */
    public function rescheduleBooking(Request $request, $id_booking): RedirectResponse
    {
        $request->validate([
            'jadwal_to_reschedule'   => ['required', 'array'],
            'jadwal_to_reschedule.*' => ['exists:detail_booking,id_jadwal'],
        ]);

        $booking = Booking::with('detailBookings.jadwal')
            ->where('id_booking', $id_booking)
            ->where('id_user', Auth::id())
            ->firstOrFail();

        $hariIni = \Carbon\Carbon::now()->startOfDay();

        $jadwalTerpilih = $booking->detailBookings->whereIn('id_jadwal', $request->jadwal_to_reschedule);
        foreach ($jadwalTerpilih as $detail) {
            $jadwalMulai = \Carbon\Carbon::parse($detail->jadwal->tanggal)->startOfDay();
            if ($hariIni->diffInDays($jadwalMulai, false) <= 3) {
                return back()->with(
                    'error',
                    'Permintaan Ubah Jadwal ditolak. Terdapat jadwal yang dipilih sudah mendekati maksimal H-3 sebelum jadwal bermain.'
                );
            }
        }

        session([
            'reschedule_booking_id' => $booking->id_booking,
            'reschedule_jadwal_ids' => $request->jadwal_to_reschedule,
        ]);

        $uniqueDates = Jadwal::whereIn('id_jadwal', $request->jadwal_to_reschedule)->distinct()->count('tanggal');

        return redirect()->route('booking')
            ->with('success', 'Silakan pilih jadwal pengganti untuk ' . $uniqueDates . ' hari.');
    }

    /**
     * Membatalkan mode reschedule dan mengembalikan ke halaman mybooking.
     */
    public function cancelRescheduleSession(): RedirectResponse
    {
        session()->forget(['reschedule_booking_id', 'reschedule_jadwal_ids']);

        return redirect()->route('mybooking')
            ->with('success', 'Mode Ubah Jadwal dibatalkan. Jadwal lama Anda tetap aman dan tidak berubah.');
    }
}