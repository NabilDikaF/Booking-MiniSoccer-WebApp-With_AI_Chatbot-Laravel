<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pembayaran;

class LaporanController extends Controller
{
    /**
     * Menghitung total pendapatan bersih dalam rentang waktu.
     * Pendapatan = pembayaran Valid dari booking yang TIDAK dibatalkan.
     */
    private function calculateRevenue($startDate, $endDate): float
    {
        return Pembayaran::where('status_pembayaran', 'Valid')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereHas('booking', fn($q) => $q->where('status_booking', '!=', 'Dibatalkan'))
            ->sum('nominal_dibayar');
    }

    /**
     * Membangun data transaksi gabungan (pemasukan + pengeluaran/refund) berdasarkan filter.
     * Pengeluaran = pembayaran Valid dari booking yang sudah Dibatalkan (refund).
     */
    private function buildTransactionData(?string $start, ?string $end): array
    {
        // Query pemasukan: pembayaran valid dari booking aktif
        $pemasukanQuery = Pembayaran::where('status_pembayaran', 'Valid')
            ->whereHas('booking', fn($q) => $q->where('status_booking', '!=', 'Dibatalkan'));

        // Query pengeluaran: pembayaran valid dari booking yang DIBATALKAN (refund)
        $pengeluaranQuery = Pembayaran::where('status_pembayaran', 'Valid')
            ->whereHas('booking', fn($q) => $q->where('status_booking', 'Dibatalkan'));

        if ($start && $end) {
            $pemasukanQuery->whereBetween('created_at', [$start . ' 00:00:00', $end . ' 23:59:59']);
            $pengeluaranQuery->whereBetween('created_at', [$start . ' 00:00:00', $end . ' 23:59:59']);
        }

        $pemasukanList   = $pemasukanQuery->get();
        $pengeluaranList = $pengeluaranQuery->get();

        $totalPemasukan   = 0;
        $totalPengeluaran = 0;
        $transactions     = [];

        foreach ($pemasukanList as $p) {
            $totalPemasukan += $p->nominal_dibayar;
            $transactions[] = [
                'tanggal'         => $p->created_at->format('Y-m-d H:i:s'),
                'tanggal_display' => $p->created_at->translatedFormat('d M Y, H:i'),
                'tipe'            => 'Masuk',
                'deskripsi'       => 'Pembayaran ' . $p->jenis_pembayaran . ' (Order #' . $p->id_booking . ')',
                'nominal'         => $p->nominal_dibayar,
            ];
        }

        foreach ($pengeluaranList as $p) {
            $totalPengeluaran += $p->nominal_dibayar;
            $transactions[] = [
                'tanggal'         => $p->created_at->format('Y-m-d H:i:s'),
                'tanggal_display' => $p->created_at->translatedFormat('d M Y, H:i'),
                'tipe'            => 'Keluar',
                'deskripsi'       => 'Refund Booking #' . $p->id_booking,
                'nominal'         => $p->nominal_dibayar,
            ];
        }

        // Urutkan berdasarkan tanggal terbaru
        usort($transactions, fn($a, $b) => strtotime($b['tanggal']) - strtotime($a['tanggal']));

        return compact('totalPemasukan', 'totalPengeluaran', 'transactions');
    }

    /**
     * Menampilkan halaman laporan admin.
     */
    public function laporan(Request $request)
    {
        // Mingguan
        $startMingguIni  = now()->copy()->startOfWeek();
        $endMingguIni    = now()->copy()->endOfWeek();
        $startMingguLalu = now()->copy()->subWeek()->startOfWeek();
        $endMingguLalu   = now()->copy()->subWeek()->endOfWeek();

        $pendapatanMingguIni  = $this->calculateRevenue($startMingguIni, $endMingguIni);
        $pendapatanMingguLalu = $this->calculateRevenue($startMingguLalu, $endMingguLalu);

        // Bulanan
        $startBulanIni  = now()->copy()->startOfMonth();
        $endBulanIni    = now()->copy()->endOfMonth();
        $startBulanLalu = now()->copy()->subMonth()->startOfMonth();
        $endBulanLalu   = now()->copy()->subMonth()->endOfMonth();

        $pendapatanBulanIni  = $this->calculateRevenue($startBulanIni, $endBulanIni);
        $pendapatanBulanLalu = $this->calculateRevenue($startBulanLalu, $endBulanLalu);

        if ($request->ajax()) {
            $compare = $request->get('compare', 'mingguan');
            if ($compare === 'bulanan') {
                return response()->json([
                    'current'      => $pendapatanBulanIni,
                    'past'         => $pendapatanBulanLalu,
                    'currentLabel' => 'Bulan Ini',
                    'pastLabel'    => 'Bulan Lalu',
                ]);
            }
            return response()->json([
                'current'      => $pendapatanMingguIni,
                'past'         => $pendapatanMingguLalu,
                'currentLabel' => 'Minggu Ini',
                'pastLabel'    => 'Minggu Lalu',
            ]);
        }

        return view('admin-laporan', compact(
            'pendapatanMingguIni', 'pendapatanMingguLalu',
            'pendapatanBulanIni', 'pendapatanBulanLalu'
        ));
    }

    /**
     * Halaman cetak laporan perbandingan pendapatan.
     */
    public function cetakPerbandingan(Request $request)
    {
        $compare = $request->get('compare', 'mingguan');

        if ($compare === 'bulanan') {
            $startIni  = now()->copy()->startOfMonth();
            $endIni    = now()->copy()->endOfMonth();
            $startLalu = now()->copy()->subMonth()->startOfMonth();
            $endLalu   = now()->copy()->subMonth()->endOfMonth();
            $lblIni    = 'Bulan Ini (' . $startIni->translatedFormat('F Y') . ')';
            $lblLalu   = 'Bulan Lalu (' . $startLalu->translatedFormat('F Y') . ')';
        } else {
            $startIni  = now()->copy()->startOfWeek();
            $endIni    = now()->copy()->endOfWeek();
            $startLalu = now()->copy()->subWeek()->startOfWeek();
            $endLalu   = now()->copy()->subWeek()->endOfWeek();
            $lblIni    = 'Minggu Ini (' . $startIni->translatedFormat('d M') . ' - ' . $endIni->translatedFormat('d M Y') . ')';
            $lblLalu   = 'Minggu Lalu (' . $startLalu->translatedFormat('d M') . ' - ' . $endLalu->translatedFormat('d M Y') . ')';
        }

        $pendapatanIni  = $this->calculateRevenue($startIni, $endIni);
        $pendapatanLalu = $this->calculateRevenue($startLalu, $endLalu);

        return view('admin-cetak-perbandingan', compact(
            'compare', 'pendapatanIni', 'pendapatanLalu', 'lblIni', 'lblLalu'
        ));
    }

    /**
     * AJAX endpoint untuk data transaksi pendapatan.
     */
    public function getPendapatanData(Request $request)
    {
        $start = $request->get('start_date');
        $end   = $request->get('end_date');

        $data = $this->buildTransactionData($start, $end);

        return response()->json([
            'total_masuk'  => $data['totalPemasukan'],
            'total_keluar' => $data['totalPengeluaran'],
            'total_bersih' => $data['totalPemasukan'] - $data['totalPengeluaran'],
            'transactions' => $data['transactions'],
        ]);
    }

    /**
     * Halaman cetak laporan rincian pendapatan.
     */
    public function cetakPendapatan(Request $request)
    {
        $start  = $request->get('start_date');
        $end    = $request->get('end_date');
        $filter = $request->get('filter', 'semua');

        $data         = $this->buildTransactionData($start, $end);
        $totalMasuk   = $data['totalPemasukan'];
        $totalKeluar  = $data['totalPengeluaran'];
        $totalBersih  = $totalMasuk - $totalKeluar;
        $transactions = $data['transactions'];

        // Filter berdasarkan dropdown
        if ($filter === 'masuk') {
            $transactions = array_filter($transactions, fn($t) => $t['tipe'] === 'Masuk');
        } elseif ($filter === 'keluar') {
            $transactions = array_filter($transactions, fn($t) => $t['tipe'] === 'Keluar');
        }

        return view('admin-cetak-pendapatan', compact(
            'start', 'end', 'filter', 'totalMasuk', 'totalKeluar', 'totalBersih', 'transactions'
        ));
    }
}
