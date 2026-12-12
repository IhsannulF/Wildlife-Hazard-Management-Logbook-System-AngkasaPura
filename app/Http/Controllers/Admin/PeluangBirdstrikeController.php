<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MasterAlatDispersal;
use App\Models\Pengaturan;
use App\Services\Ai\PeluangNarrativeService;
use App\Services\Risk\BirdstrikeProbabilityService;
use App\Support\GridCode;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Dashboard peluang bird strike per grid per slot 30 menit (PRD v2.1 FR-2.6): heatmap slot sekarang,
 * timeline 0–3 jam per runway, panel faktor penyumbang, dan tombol aksi cepat.
 * Parameter `waktu` menghitung ulang pada waktu lampau (simulasi) tanpa menyimpan hasil.
 */
class PeluangBirdstrikeController extends Controller
{
    /**
     * Hasil tersimpan dianggap basi setelah selang ini dan dihitung ulang saat halaman dibuka.
     */
    private const STALE_AFTER_MINUTES = 15;

    /**
     * Kata kunci nama alat untuk tombol aksi cepat; tombol disembunyikan bila alatnya tidak ada/nonaktif.
     *
     * @var array<string, array{label: string, kata_kunci: string}>
     */
    private const QUICK_ACTIONS = [
        'patroli' => ['label' => 'Patroli kendaraan', 'kata_kunci' => 'Patroli'],
        'pyro' => ['label' => 'Pyro', 'kata_kunci' => 'Pyro'],
        'laser' => ['label' => 'Laser', 'kata_kunci' => 'Laser'],
    ];

    public function index(Request $request, BirdstrikeProbabilityService $probability): View
    {
        $filters = $request->validate([
            'waktu' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'grid' => ['nullable', 'string', 'max:20'],
        ]);

        $timezone = config('whms_risk.zona_waktu');
        $isSimulation = isset($filters['waktu']);

        if ($isSimulation) {
            $result = $probability->predict(CarbonImmutable::createFromFormat('Y-m-d\TH:i', $filters['waktu'], $timezone));
            $result['dihitung_pada'] = CarbonImmutable::now($timezone)->format('Y-m-d H:i:s');
        } else {
            $result = $probability->latest();
            $isStale = $result === null
                || CarbonImmutable::parse($result['dihitung_pada'], $timezone)->lt(CarbonImmutable::now($timezone)->subMinutes(self::STALE_AFTER_MINUTES));

            if ($isStale) {
                $probability->refresh(withForecast: true);
                $result = $probability->latest();
            }
        }

        $rows = collect($result['baris']);
        $currentSlot = $result['slot'][0];
        $currentRows = $rows->where('slot_mulai', $currentSlot)->keyBy('grid');
        $ranking = $currentRows->sortByDesc('peluang')->values();

        $selectedGrid = GridCode::normalize($filters['grid'] ?? null);
        if (! $currentRows->has($selectedGrid)) {
            $selectedGrid = $ranking->first()['grid'];
        }

        return view('admin.ai.peluang.index', [
            'isSimulation' => $isSimulation,
            'waktuInput' => $filters['waktu'] ?? '',
            'waktuAcuan' => CarbonImmutable::parse($result['waktu_acuan'], $timezone),
            'dihitungPada' => CarbonImmutable::parse($result['dihitung_pada'], $timezone),
            'slots' => array_map(fn (string $slot): CarbonImmutable => CarbonImmutable::parse($slot, $timezone), $result['slot']),
            'heatmap' => $currentRows->all(),
            'topGrids' => $ranking->take(10)->all(),
            'categoryCounts' => $currentRows->countBy('kategori')->all(),
            'timeline' => $this->runwayTimeline($rows, $result['slot']),
            'selectedGrid' => $selectedGrid,
            'selected' => $currentRows->get($selectedGrid),
            'selectedTimeline' => $rows->where('grid', $selectedGrid)->sortBy('slot_mulai')->values()->all(),
            'quickActions' => $this->quickActions(),
            'backtest' => Pengaturan::latestBacktest(),
        ]);
    }

    /**
     * Narasi ringkas FR-2.7 untuk hasil tersimpan terbaru; dimuat terpisah agar halaman tidak menunggu Gemini.
     */
    public function narasi(PeluangNarrativeService $narrative): JsonResponse
    {
        $result = app(BirdstrikeProbabilityService::class)->latest();

        if ($result === null) {
            return response()->json(['teks' => 'Belum ada data peluang untuk diringkas.', 'sumber' => PeluangNarrativeService::SOURCE_TEMPLATE]);
        }

        return response()->json($narrative->narrate($result));
    }

    /**
     * Peluang tertinggi tiap runway per slot (grid dikelompokkan ke runway terdekat).
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  list<string>  $slots
     * @return array<string, list<array<string, mixed>>>
     */
    private function runwayTimeline(Collection $rows, array $slots): array
    {
        $timeline = [];
        foreach (['10', '28'] as $runway) {
            $runwayRows = $rows->where('runway', $runway);
            $timeline[$runway] = array_map(
                fn (string $slot): array => $runwayRows->where('slot_mulai', $slot)->sortByDesc('peluang')->first() ?? ['peluang' => 0.0, 'kategori' => BirdstrikeProbabilityService::CATEGORY_LOW, 'grid' => '-'],
                $slots
            );
        }

        return $timeline;
    }

    /**
     * @return array<string, array{label: string, alat_id: int}>
     */
    private function quickActions(): array
    {
        $tools = MasterAlatDispersal::query()->aktif()->orderBy('id')->get(['id', 'nama_alat']);
        $actions = [];

        foreach (self::QUICK_ACTIONS as $key => $action) {
            $tool = $tools->first(fn (MasterAlatDispersal $tool): bool => stripos($tool->nama_alat, $action['kata_kunci']) !== false);
            if ($tool !== null) {
                $actions[$key] = ['label' => $action['label'], 'alat_id' => $tool->id];
            }
        }

        return $actions;
    }
}
