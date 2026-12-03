<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\Harga;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Database\QueryException;

class JadwalController extends Controller
{
    /**
     * Menampilkan daftar jadwal operasional
     */
    public function index(Request $request)
    {
        // Ambil filter tanggal dari request, default ke hari ini
        $tanggal = $request->input('tanggal', now()->toDateString());

        // Ambil jadwal khusus untuk tanggal tersebut, jadikan keyBy id_harga untuk akses mudah
        $jadwals = Jadwal::where('tanggal', $tanggal)
            ->get()
            ->keyBy('id_harga');

        // Ambil semua daftar harga dasar (jam operasional)
        $hargas = Harga::orderBy('jam_mulai', 'asc')->get();

        return view('admin.jadwal.index', compact('jadwals', 'hargas', 'tanggal'));
    }

    /**
     * Memperbarui jadwal untuk satu hari spesifik secara sinkron (ON/OFF toggles)
     */
    public function updateDaily(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'id_harga' => 'nullable|array',
            'id_harga.*' => 'exists:harga,id_harga',
        ]);

        $tanggal = $request->tanggal;
        $selectedHargas = $request->id_harga ?? [];

        $existingJadwals = Jadwal::where('tanggal', $tanggal)->get()->keyBy('id_harga');
        $allHargas = Harga::where('blok_waktu', '!=', 'Potongan Member')->pluck('id_harga')->toArray();

        foreach ($allHargas as $id_harga) {
            $isActiveInRequest = in_array($id_harga, $selectedHargas);
            $jadwal = $existingJadwals->get($id_harga);

            if ($jadwal && $jadwal->status_jadwal !== 'Terbooking') {
                if ($isActiveInRequest && $jadwal->status_jadwal === 'Tutup') {
                    $jadwal->update(['status_jadwal' => 'Tersedia']);
                } elseif (!$isActiveInRequest && $jadwal->status_jadwal === 'Tersedia') {
                    $jadwal->update(['status_jadwal' => 'Tutup']);
                }
            }
        }

        return back()->with('success', 'Status jadwal harian berhasil diperbarui!');
    }

    /**
     * Menampilkan form untuk men-generate jadwal massal secara manual
     */
    public function create()
    {
        $hargas = Harga::orderBy('jam_mulai', 'asc')->get();
        return view('admin.jadwal.create', compact('hargas'));
    }

    /**
     * Memproses pembuatan jadwal massal berdasarkan rentang tanggal
     */
    public function storeGenerate(Request $request)
    {
        $request->validate([
            'tanggal_mulai'   => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'id_harga'        => ['required', 'array', 'min:1'],
            'id_harga.*'      => ['exists:harga,id_harga'],
        ], [
            'id_harga.required' => 'Silakan centang minimal satu jam operasional.'
        ]);

        $mulai = Carbon::parse($request->tanggal_mulai);
        $selesai = Carbon::parse($request->tanggal_selesai);
        $selectedHargas = $request->id_harga;

        $dataJadwal = [];
        $now = now();

        // Looping dari tanggal mulai sampai tanggal selesai
        for ($date = $mulai; $date->lte($selesai); $date->addDay()) {
            foreach ($selectedHargas as $id_harga) {
                $dataJadwal[] = [
                    'tanggal'       => $date->toDateString(),
                    'id_harga'      => $id_harga,
                    'status_jadwal' => 'Tersedia',
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ];
            }
        }

        foreach (array_chunk($dataJadwal, 500) as $chunk) {
            Jadwal::insertOrIgnore($chunk);
        }

        return redirect()->route('jadwal.index')
                         ->with('success', 'Jadwal lapangan berhasil ditambahkan!');
    }

    /**
     * Menampilkan form untuk mengubah status jadwal tertentu
     * (Misal: Admin ingin menutup lapangan pada jam tertentu karena perbaikan)
     */
    public function edit($id_jadwal)
    {
        $jadwal = Jadwal::with('harga')->findOrFail($id_jadwal);
        return view('admin-jadwal.edit', compact('jadwal'));
    }

    /**
     * Menyimpan perubahan status jadwal
     */
    public function update(Request $request, $id_jadwal)
    {
        $request->validate([
            'status_jadwal' => ['required', 'in:Tersedia,Pending,Terbooking,Maintenance,Tutup']
        ]);

        $jadwal = Jadwal::findOrFail($id_jadwal);
        $jadwal->update([
            'status_jadwal' => $request->status_jadwal
        ]);

        return redirect()->route('jadwal.index')
                         ->with('success', 'Status jadwal berhasil diperbarui.');
    }

    /**
     * Menampilkan halaman khusus untuk menghapus jadwal secara permanen
     */
    public function deletePage(Request $request)
    {
        $tanggal = $request->input('tanggal', now()->toDateString());

        $jadwals = Jadwal::where('tanggal', $tanggal)
            ->get()
            ->keyBy('id_harga');

        $hargas = Harga::orderBy('jam_mulai', 'asc')->get();

        return view('admin.jadwal.delete', compact('jadwals', 'hargas', 'tanggal'));
    }

    /**
     * Menghapus jadwal-jadwal yang dipilih secara permanen
     */
    public function deleteMass(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'id_harga' => 'required|array|min:1',
        ], [
            'id_harga.required' => 'Silakan pilih minimal satu jadwal untuk dihapus.'
        ]);

        $tanggal = $request->tanggal;
        $ids = $request->id_harga;

        try {
            // Kita hanya menghapus jadwal yang statusnya bukan 'Terbooking'
            $deletedCount = Jadwal::where('tanggal', $tanggal)
                  ->whereIn('id_harga', $ids)
                  ->where('status_jadwal', '!=', 'Terbooking')
                  ->delete();

            if ($deletedCount > 0) {
                return redirect()->route('jadwal.index')->with('success', "$deletedCount Jadwal berhasil dihapus secara permanen.");
            } else {
                return redirect()->route('jadwal.index')->with('error', "Tidak ada jadwal yang dapat dihapus (mungkin sudah ter-booking).");
            }
        } catch (QueryException $e) {
            return back()->with('error', 'Gagal menghapus jadwal karena masih terikat dengan data lain.');
        }
    }

    /**
     * Menghapus jadwal tertentu (hanya bisa jika belum di-booking)
     */
    public function destroy($id_jadwal)
    {
        try {
            $jadwal = Jadwal::findOrFail($id_jadwal);
            
            if ($jadwal->status_jadwal === 'Terbooking') {
                return back()->with('error', 'Jadwal ini tidak bisa dihapus karena sudah dibooking pelanggan.');
            }

            $jadwal->delete();

            return redirect()->route('jadwal.index')
                             ->with('success', 'Jadwal berhasil dihapus.');

        } catch (QueryException $e) {
            return back()->with('error', 'Jadwal ini sedang terikat dengan data transaksi dan tidak dapat dihapus.');
        }
    }
}