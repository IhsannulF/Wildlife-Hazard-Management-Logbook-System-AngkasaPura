<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\MasterAlatDispersal;
use App\Models\TindakanPengusiran;
use App\Services\Risk\BirdstrikeProbabilityService;
use App\Services\Risk\ObservationPointService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UserDashboardController extends Controller
{
    /**
     * Dashboard petugas: metrik pribadi, cuaca, peluang birdstrike, titik kunjungan, dan log pengusiran.
     */
    public function index(ObservationPointService $observationPoints, BirdstrikeProbabilityService $probability): View
    {
        $user = Auth::user();

        ['totalLaporanSaya' => $totalLaporanSaya, 'menungguValidasi' => $menungguValidasi, 'sudahDitangani' => $sudahDitangani] = $this->personalMetrics($user->id);

        $alatDispersal = MasterAlatDispersal::query()->aktif()->orderBy('id')->get(['id', 'nama_alat']);
        $pengusiranTerakhir = TindakanPengusiran::query()
            ->with('alat:id,nama_alat')
            ->where('user_id', $user->id)
            ->latest('waktu')
            ->limit(5)
            ->get();

        // F3: urutan kunjungan titik P1–P9 dari temuan burung beberapa hari terakhir.
        $kunjungiHariIni = $observationPoints->visitToday();

        // F2: grid dengan peluang bird strike tertinggi pada slot sekarang dari perhitungan tersimpan terakhir.
        $peluangTerakhir = $probability->latest();
        $peluangSekarang = $peluangTerakhir === null ? null : [
            'slot_mulai' => $peluangTerakhir['slot'][0],
            'dihitung_pada' => $peluangTerakhir['dihitung_pada'],
            'grid' => collect($peluangTerakhir['baris'])
                ->where('slot_mulai', $peluangTerakhir['slot'][0])
                ->sortByDesc('peluang')
                ->take(5)
                ->values()
                ->all(),
        ];

        return view('user.dashboard', compact(
            'kunjungiHariIni',
            'peluangSekarang',
            'alatDispersal',
            'pengusiranTerakhir',
            'user',
            'totalLaporanSaya',
            'menungguValidasi',
            'sudahDitangani',
        ));
    }

    /**
     * Halaman riwayat berita acara milik petugas, dengan filter status, pencarian, dan rentang tanggal.
     */
    public function beritaAcara(Request $request): View
    {
        $user = Auth::user();
        $search = trim($request->query('search', ''));
        $statusFilter = $request->query('status', '');
        $startDate = $request->query('start_date', $request->query('tanggal_awal', ''));
        $endDate = $request->query('end_date', $request->query('tanggal_akhir', ''));
        $perPage = (int) $request->query('per_page', 10);
        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 10;
        }

        $query = Laporan::where('user_id', $user->id)
            ->with(['detailSatwa.fotoLaporan', 'fotoLaporan', 'tanggapan.user'])
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc');

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('no_laporan', 'like', "%{$search}%")
                    ->orWhere('area_inspeksi', 'like', "%{$search}%")
                    ->orWhere('grid_lokasi', 'like', "%{$search}%")
                    ->orWhereHas('detailSatwa', function ($sq) use ($search) {
                        $sq->where('nama_satwa', 'like', "%{$search}%")
                            ->orWhere('grid', 'like', "%{$search}%");
                    });
            });
        }

        if ($statusFilter === 'belum') {
            $query->where(function ($q) {
                $q->where('status', 'belum')->orWhereNull('status');
            });
        } elseif ($statusFilter === 'sudah') {
            $query->where('status', 'sudah');
        }

        if (! empty($startDate)) {
            $query->whereDate('tanggal', '>=', $startDate);
        }
        if (! empty($endDate)) {
            $query->whereDate('tanggal', '<=', $endDate);
        }

        $laporans = $query->paginate($perPage)->withQueryString();

        ['totalLaporanSaya' => $totalLaporanSaya, 'menungguValidasi' => $menungguValidasi, 'sudahDitangani' => $sudahDitangani] = $this->personalMetrics($user->id);

        return view('user.berita-acara', compact(
            'user',
            'totalLaporanSaya',
            'menungguValidasi',
            'sudahDitangani',
            'laporans',
            'search',
            'statusFilter',
            'startDate',
            'endDate',
            'perPage'
        ));
    }

    /**
     * Jumlah laporan petugas: total, menunggu verifikasi, dan sudah ditangani.
     *
     * @return array{totalLaporanSaya: int, menungguValidasi: int, sudahDitangani: int}
     */
    private function personalMetrics(int $userId): array
    {
        $baseQuery = Laporan::where('user_id', $userId);

        return [
            'totalLaporanSaya' => (clone $baseQuery)->count(),
            'menungguValidasi' => (clone $baseQuery)->where(function ($q) {
                $q->where('status', 'belum')->orWhereNull('status');
            })->count(),
            'sudahDitangani' => (clone $baseQuery)->where('status', 'sudah')->count(),
        ];
    }
}
