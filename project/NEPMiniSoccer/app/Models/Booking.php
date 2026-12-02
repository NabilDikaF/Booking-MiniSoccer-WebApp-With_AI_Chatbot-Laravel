<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Booking extends Model
{
    protected $table = 'booking';
    protected $primaryKey = 'id_booking';

    // PK berupa string (BKG-2105-001), bukan integer
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id_booking',
        'id_user',
        'tipe_booking',
        'nama_tim',
        'status_booking',
        'total_tagihan',
        'payment_reminder_sent',
    ];

    // Generate kode booking otomatis sebelum disimpan
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($booking) {
            if (empty($booking->id_booking)) {
                $booking->id_booking = self::generateKode();
            }
        });
    }

    // Format: BKG-DDMM-XXX (contoh: BKG-2105-001)
    private static function generateKode(): string
    {
        $tanggal = now()->format('dm');
        $prefix  = "BKG-{$tanggal}-";

        $generate = function () use ($prefix): string {
            // lockForUpdate() is effective only inside a transaction.
            // This closure is always called within one (see below).
            $lastBooking = self::where('id_booking', 'like', $prefix . '%')
                ->orderBy('id_booking', 'desc')
                ->lockForUpdate()
                ->first();

            $urutan = $lastBooking
                ? str_pad((int) substr($lastBooking->id_booking, -3) + 1, 3, '0', STR_PAD_LEFT)
                : '001';

            return $prefix . $urutan;
        };

        // If called inside an existing transaction (normal new-booking / reschedule flow),
        // the outer transaction's lock is already active — run directly.
        // If somehow called outside a transaction, wrap it to guarantee the lock works.
        if (\Illuminate\Support\Facades\DB::transactionLevel() > 0) {
            return $generate();
        }

        return \Illuminate\Support\Facades\DB::transaction($generate);
    }

    // Booking ini milik siapa
    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }

    // Booking ini terdiri dari jadwal-jadwal apa saja
    public function detailBookings()
    {
        return $this->hasMany(DetailBooking::class, 'id_booking', 'id_booking');
    }

    // Shortcut langsung ke jadwal (melewati detail_booking)
    public function jadwals()
    {
        return $this->belongsToMany(
            Jadwal::class,
            'detail_booking',   // Nama tabel pivot
            'id_booking',       // FK di pivot → booking
            'id_jadwal',        // FK di pivot → jadwal
            'id_booking',       // PK di booking
            'id_jadwal'         // PK di jadwal
            )->withPivot('harga_final')->withTimestamps();
    }

    // Booking ini punya pembayaran apa saja
    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'id_booking', 'id_booking');
    }

    // Ambil pembayaran terakhir
    public function pembayaranTerakhir()
    {
        return $this->hasOne(Pembayaran::class, 'id_booking', 'id_booking')
                    ->latestOfMany('waktu_pembayaran');
    }

    // Auto-update status Lunas menjadi Selesai jika jadwal sudah berlalu
    public static function updateStatusSelesai($userId = null)
    {
        $now = \Carbon\Carbon::now();

        // 1. Pre-filter: hanya ambil booking yang SEMUA tanggal jadwalnya sudah lewat (hari ini atau kemarin)
        $query = self::with('detailBookings.jadwal.harga')
            ->whereIn('status_booking', ['Lunas', 'Confirmed'])
            ->whereDoesntHave('detailBookings.jadwal', function ($q) {
                // Exclude booking yang masih punya jadwal di masa depan
                $q->whereDate('tanggal', '>', today());
            });
        
        if ($userId) {
            $query->where('id_user', $userId);
        }

        $bookings = $query->get();

        foreach ($bookings as $booking) {
            if ($booking->isPastPlayTime()) {
                $booking->update(['status_booking' => 'Selesai']);
            }
        }

        // 2. Auto-cancel: booking 'Menunggu Pembayaran' yang jadwalnya sudah lewat
        $queryUnpaid = self::with('detailBookings.jadwal.harga')
            ->where('status_booking', 'Menunggu Pembayaran')
            ->whereDoesntHave('detailBookings.jadwal', function ($q) {
                $q->whereDate('tanggal', '>=', today());
            });
        
        if ($userId) {
            $queryUnpaid->where('id_user', $userId);
        }

        $unpaidBookings = $queryUnpaid->get();
        $jadwalIdsToFree = [];

        foreach ($unpaidBookings as $booking) {
            if ($booking->isPastPlayTime()) {
                $booking->update(['status_booking' => 'Dibatalkan']);
                foreach ($booking->detailBookings as $detail) {
                    if ($detail->id_jadwal) {
                        $jadwalIdsToFree[] = $detail->id_jadwal;
                    }
                }
            }
        }

        // Batch update jadwal — 1 query alih-alih N query
        if (!empty($jadwalIdsToFree)) {
            \App\Models\Jadwal::whereIn('id_jadwal', $jadwalIdsToFree)
                ->update(['status_jadwal' => 'Tersedia']);
        }
    }

    /**
     * Cek apakah pesanan sudah melewati jadwal bermain (waktu_selesai terakhir).
     *
     * @requires detailBookings.jadwal.harga must be eager-loaded on this instance.
     */
    public function isPastPlayTime(): bool
    {
        $now              = \Carbon\Carbon::now();
        $waktuSelesaiTerakhir = null;

        foreach ($this->detailBookings as $detail) {
            if (!$detail->jadwal || !$detail->jadwal->harga) {
                continue;
            }

            $waktuSelesai = $this->parseJadwalTime($detail->jadwal->tanggal, $detail->jadwal->harga->jam_selesai);

            if (!$waktuSelesaiTerakhir || $waktuSelesai->greaterThan($waktuSelesaiTerakhir)) {
                $waktuSelesaiTerakhir = $waktuSelesai;
            }
        }

        return $waktuSelesaiTerakhir && $now->greaterThan($waktuSelesaiTerakhir);
    }

    /**
     * Cek apakah sekarang sedang berada pada waktu bermain (antara jam mulai dan jam selesai).
     *
     * @requires detailBookings.jadwal.harga must be eager-loaded on this instance.
     */
    public function isPlayingTime(): bool
    {
        $now                  = \Carbon\Carbon::now();
        $waktuMulaiAwal       = null;
        $waktuSelesaiTerakhir = null;

        foreach ($this->detailBookings as $detail) {
            if (!$detail->jadwal || !$detail->jadwal->harga) {
                continue;
            }

            $waktuMulai   = $this->parseJadwalTime($detail->jadwal->tanggal, $detail->jadwal->harga->jam_mulai);
            $waktuSelesai = $this->parseJadwalTime($detail->jadwal->tanggal, $detail->jadwal->harga->jam_selesai);

            if (!$waktuMulaiAwal || $waktuMulai->lessThan($waktuMulaiAwal)) {
                $waktuMulaiAwal = $waktuMulai;
            }

            if (!$waktuSelesaiTerakhir || $waktuSelesai->greaterThan($waktuSelesaiTerakhir)) {
                $waktuSelesaiTerakhir = $waktuSelesai;
            }
        }

        return $waktuMulaiAwal
            && $waktuSelesaiTerakhir
            && $now->between($waktuMulaiAwal, $waktuSelesaiTerakhir);
    }

    /**
     * Combine a jadwal date with a time string into a Carbon datetime.
     *
     * Jadwal::$casts declares 'tanggal' => 'date', so it is always a Carbon instance
     * when loaded through Eloquent. This helper centralises that assumption in one place.
     */
    private function parseJadwalTime(\Carbon\Carbon $tanggal, string $time): \Carbon\Carbon
    {
        return \Carbon\Carbon::parse($tanggal->toDateString() . ' ' . $time);
    }
}