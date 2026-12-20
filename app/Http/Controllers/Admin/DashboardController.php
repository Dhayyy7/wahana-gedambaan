<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kapal;
use App\Models\Pengeluaran;
use App\Models\Tiket;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan halaman utama dashboard dengan metrik dinamis yang disesuaikan berdasarkan peran (role).
     */
    public function index(): View
    {
        User::ensureSchemaUpdated();
        Pengeluaran::ensureSchemaUpdated();
        Tiket::syncExpiredTickets();

        /** @var User $user */
        $user = Auth::user();
        $user->load('kapal');

        $scopedKapalId = $user->scopedKapalId();
        $scopedKapal = $user->kapal;

        $tiketQuery = fn () => Tiket::when($scopedKapalId !== null, fn ($q) => $q->where('kapal_id', $scopedKapalId));
        $kapalQuery = fn () => Kapal::when($scopedKapalId !== null, fn ($q) => $q->where('id', $scopedKapalId));

        // 1. Metrik Umum, Superadmin & Admin Wahana
        $totalPemesanan = $tiketQuery()->count();
        $pemesananMingguIni = $tiketQuery()->where('tanggal_pemesanan', '>=', now()->startOfWeek())->count();
        $pemesananMingguLalu = $tiketQuery()->whereBetween('tanggal_pemesanan', [
            now()->subWeek()->startOfWeek(),
            now()->subWeek()->endOfWeek(),
        ])->count();

        $persenPemesanan = $pemesananMingguLalu > 0
            ? round((($pemesananMingguIni - $pemesananMingguLalu) / $pemesananMingguLalu) * 100)
            : ($pemesananMingguIni > 0 ? 100 : 0);

        $pelangganAktif = $tiketQuery()->distinct('nama_pembeli')->count('nama_pembeli');

        $totalKapal = $kapalQuery()->count();
        $kapalTersedia = $kapalQuery()->where('status', Kapal::STATUS_TERSEDIA)->count();
        $kapalBerlayar = $kapalQuery()->where('status', Kapal::STATUS_SEDANG_BERLAYAR)->count();
        $kapalMaintenance = $kapalQuery()->where('status', Kapal::STATUS_MAINTENANCE)->count();

        $pendapatanBulanIni = $tiketQuery()
            ->where('status', '!=', Tiket::STATUS_BATAL)
            ->whereMonth('tanggal_pemesanan', now()->month)
            ->whereYear('tanggal_pemesanan', now()->year)
            ->sum('total_bayar');

        $pendapatanBulanLalu = $tiketQuery()
            ->where('status', '!=', Tiket::STATUS_BATAL)
            ->whereMonth('tanggal_pemesanan', now()->subMonth()->month)
            ->whereYear('tanggal_pemesanan', now()->subMonth()->year)
            ->sum('total_bayar');

        $persenPendapatan = $pendapatanBulanLalu > 0
            ? round((($pendapatanBulanIni - $pendapatanBulanLalu) / $pendapatanBulanLalu) * 100)
            : ($pendapatanBulanIni > 0 ? 100 : 0);

        $tiketPending = $tiketQuery()->where('status', Tiket::STATUS_PENDING)->count();
        $tiketSelesai = $tiketQuery()->where('status', Tiket::STATUS_SELESAI)->count();
        $tiketBatal = $tiketQuery()->where('status', Tiket::STATUS_BATAL)->count();

        // Tren 7 Hari
        $hariIni = now()->startOfDay();
        $tren7Hari = collect(range(6, 0))->map(function ($daysAgo) use ($hariIni, $tiketQuery) {
            $tgl = (clone $hariIni)->subDays($daysAgo);
            $count = $tiketQuery()->whereDate('tanggal_pemesanan', $tgl->toDateString())->count();
            $pendapatan = $tiketQuery()
                ->where('status', '!=', Tiket::STATUS_BATAL)
                ->whereDate('tanggal_pemesanan', $tgl->toDateString())
                ->sum('total_bayar');

            return [
                'tanggal' => $tgl->format('d M'),
                'hari' => $tgl->translatedFormat('D'),
                'count' => $count,
                'pendapatan' => $pendapatan,
            ];
        });

        $maxCount = max(5, $tren7Hari->max('count') ?? 5);
        $pemesananTerbaru = $tiketQuery()
            ->with('kapal')
            ->latest('tanggal_pemesanan')
            ->take(5)
            ->get();
        $kapals = $kapalQuery()->orderBy('nama_kapal')->take(4)->get();

        $pengeluaranBulanIni = (float) Pengeluaran::when($scopedKapalId !== null, fn ($q) => $q->where('kapal_id', $scopedKapalId))
            ->whereMonth('tanggal_pengeluaran', now()->month)
            ->whereYear('tanggal_pengeluaran', now()->year)
            ->sum('nominal');

        // 2. Metrik Khusus Kasir
        $tiketHariIni = $tiketQuery()
            ->whereDate('tanggal_pemesanan', today())
            ->where('status', '!=', Tiket::STATUS_BATAL)
            ->count();

        $pendapatanHariIni = $tiketQuery()
            ->whereDate('tanggal_pemesanan', today())
            ->where('status', '!=', Tiket::STATUS_BATAL)
            ->sum('total_bayar');

        $pendapatanKemarin = $tiketQuery()
            ->whereDate('tanggal_pemesanan', today()->subDay())
            ->where('status', '!=', Tiket::STATUS_BATAL)
            ->sum('total_bayar');

        $persenPendapatanHariIni = $pendapatanKemarin > 0
            ? round((($pendapatanHariIni - $pendapatanKemarin) / $pendapatanKemarin) * 100)
            : ($pendapatanHariIni > 0 ? 100 : 0);

        $tiketPendingHariIni = $tiketQuery()
            ->whereDate('tanggal_pemesanan', today())
            ->where('status', Tiket::STATUS_PENDING)
            ->count();

        $tiketSelesaiHariIni = $tiketQuery()
            ->whereDate('tanggal_pemesanan', today())
            ->where('status', Tiket::STATUS_SELESAI)
            ->count();

        $tiketBatalHariIni = $tiketQuery()
            ->whereDate('tanggal_pemesanan', today())
            ->where('status', Tiket::STATUS_BATAL)
            ->count();

        // 3. Metrik Khusus Operator
        $scannedHariIni = Tiket::where('status', Tiket::STATUS_SELESAI)
            ->where(function ($q) {
                $q->whereDate('tanggal_scan', today())
                    ->orWhere(function ($sub) {
                        $sub->whereNull('tanggal_scan')
                            ->whereDate('updated_at', today());
                    });
            })
            ->count();

        $allKapals = Kapal::orderBy('nama_kapal')->get();

        $recentScans = Tiket::with('kapal')
            ->where('status', Tiket::STATUS_SELESAI)
            ->orderByRaw('COALESCE(tanggal_scan, updated_at) DESC')
            ->take(6)
            ->get();

        $kapalBerlayarList = Kapal::where('status', Kapal::STATUS_SEDANG_BERLAYAR)
            ->orderBy('waktu_mulai_trip', 'desc')
            ->get();

        return view('admin.dashboard.index', compact(
            'user',
            'scopedKapal',
            'totalPemesanan',
            'pemesananMingguIni',
            'persenPemesanan',
            'pelangganAktif',
            'totalKapal',
            'kapalTersedia',
            'kapalBerlayar',
            'kapalMaintenance',
            'pendapatanBulanIni',
            'persenPendapatan',
            'pengeluaranBulanIni',
            'tiketPending',
            'tiketSelesai',
            'tiketBatal',
            'tren7Hari',
            'maxCount',
            'pemesananTerbaru',
            'kapals',
            // Kasir
            'tiketHariIni',
            'pendapatanHariIni',
            'persenPendapatanHariIni',
            'tiketPendingHariIni',
            'tiketSelesaiHariIni',
            'tiketBatalHariIni',
            // Operator
            'scannedHariIni',
            'allKapals',
            'recentScans',
            'kapalBerlayarList'
        ));
    }
}
