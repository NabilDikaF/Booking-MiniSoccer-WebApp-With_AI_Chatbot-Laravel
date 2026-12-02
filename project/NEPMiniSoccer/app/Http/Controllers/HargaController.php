<?php

namespace App\Http\Controllers;

use App\Enums\HargaBlok;
use App\Models\Harga;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

class HargaController extends Controller
{
    /**
     * Menampilkan daftar blok waktu dan harga
     */
    public function index()
    {
        // Mengurutkan data berdasarkan jam mulai (Pagi ke Malam)
        $hargas = Harga::orderBy('jam_mulai', 'asc')->get();
        
        return view('admin.harga.index', compact('hargas'));
    }

    /**
     * Menampilkan form untuk menambah harga baru
     */
    public function create()
    {
        return view('admin.harga.create');
    }

    /**
     * Menyimpan data harga baru ke database (Individual)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'blok_waktu'  => ['required', 'string', 'max:50'], 
            'harga'       => ['required', 'numeric', 'min:0'],
            'jam_mulai'   => ['required'], 
            'jam_selesai' => ['required', 'after:jam_mulai'], 
        ]);

        Harga::create($validated);

        return redirect()->route('harga.index')
                         ->with('success', 'Blok waktu dan harga berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit untuk harga tertentu
     */
    public function edit($id_harga)
    {
        $harga = Harga::findOrFail($id_harga);
        return view('admin.harga.edit', compact('harga'));
    }

    /**
     * Memperbarui data satu slot harga di database (Individual)
     */
    public function update(Request $request, $id_harga)
    {
        $validated = $request->validate([
            'blok_waktu'  => ['required', 'string', 'max:50'],
            'harga'       => ['required', 'numeric', 'min:0'],
            'jam_mulai'   => ['required'],
            'jam_selesai' => ['required', 'after:jam_mulai'],
        ]);

        $harga = Harga::findOrFail($id_harga);
        $harga->update($validated);

        return redirect()->route('harga.index')
                         ->with('success', 'Data harga lapangan berhasil diperbarui.');
    }

    /**
     * Menghapus data harga dari database
     */
    public function destroy($id_harga)
    {
        try {
            $harga = Harga::findOrFail($id_harga);
            $harga->delete();

            return redirect()->route('harga.index')
                             ->with('success', 'Data harga berhasil dihapus.');
                             
        } catch (QueryException $e) {
            // Menangkap error jika data harga masih terikat dengan tabel jadwal (onDelete restrict)
            if ($e->getCode() == '23000') {
                return redirect()->route('harga.index')
                                 ->with('error', 'Gagal! Blok waktu ini tidak bisa dihapus karena sedang digunakan pada jadwal lapangan.');
            }
            
            return redirect()->route('harga.index')
                             ->with('error', 'Terjadi kesalahan pada database saat menghapus data.');
        }
    }

    /**
     * =========================================================================
     * FITUR BARU: MEMPROSES UPDATE MASAL (Sesuai Tampilan UI Dashboard Figma)
     * =========================================================================
     */
    public function updatePengaturanMassal(Request $request)
    {
        $request->validate([
            'harga_pagi'    => ['required', 'numeric', 'min:0'],
            'harga_siang'   => ['required', 'numeric', 'min:0'],
            'harga_sore'    => ['required', 'numeric', 'min:0'],
            'harga_malam'   => ['required', 'numeric', 'min:0'],
            'diskon_member' => ['nullable', 'numeric', 'min:0'],
            'slot_aktif'    => ['nullable', 'array'], 
            'slot_aktif.*'  => ['exists:harga,id_harga']
        ]);

        DB::beginTransaction();

        try {
            // Update nominal harga per blok menggunakan enum — typo-proof
            Harga::where('blok_waktu', HargaBlok::Pagi->value)->update(['harga'   => $request->harga_pagi]);
            Harga::where('blok_waktu', HargaBlok::Siang->value)->update(['harga'  => $request->harga_siang]);
            Harga::where('blok_waktu', HargaBlok::Sore->value)->update(['harga'   => $request->harga_sore]);
            Harga::where('blok_waktu', HargaBlok::Malam->value)->update(['harga'  => $request->harga_malam]);

            // Sinkronisasi sakelar aktif/nonaktif
            Harga::query()->update(['is_active' => false]);

            if ($request->has('slot_aktif')) {
                Harga::whereIn('id_harga', $request->slot_aktif)->update(['is_active' => true]);
            }

            // Simpan Diskon Member menggunakan enum untuk nama blok
            Harga::updateOrCreate(
                ['blok_waktu' => HargaBlok::PotonganMember->value],
                [
                    'harga'       => $request->diskon_member ?? 0,
                    'jam_mulai'   => '00:00:00',
                    'jam_selesai' => '00:00:00',
                    'is_active'   => true,
                ]
            );

            DB::commit();
            return redirect()->back()->with('success', 'Pengaturan jadwal dan harga berhasil disimpan!');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }
}