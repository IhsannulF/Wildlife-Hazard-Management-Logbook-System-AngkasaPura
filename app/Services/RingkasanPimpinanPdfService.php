<?php

namespace App\Services;

use App\Models\Attractor;
use App\Models\HistoriBirdstrike;
use App\Models\Mitigasi;
use App\Services\Risk\GridRiskService;
use App\Services\Risk\MitigationService;
use App\Services\Risk\ObservationPointService;
use App\Services\Statistics\BirdStatisticsService;
use App\Support\StatistikPeriode;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;
use Illuminate\Support\Str;

/**
 * PDF ringkasan untuk pimpinan (PRD v2.1 F6). Angkanya memakai layanan yang sama dengan
 * dashboard dan halaman Statistik, sehingga tidak ada perhitungan terpisah.
 */
class RingkasanPimpinanPdfService
{
    private const MAX_EVENTS = 10;

    public function __construct(
        private BirdStatisticsService $birdStatistics,
        private GridRiskService $gridRisk,
        private MitigationService $mitigation,
        private PdfMediaService $media,
        private BeritaAcaraPdfService $beritaAcaraPdf,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function payload(StatistikPeriode $period): array
    {
        $birds = $this->birdStatistics->periodSummary($period->from, $period->to);
        $scores = $this->gridRisk->scores($period->from, $period->to);
        $attractorsByGrid = $this->gridRisk->attractorsByGrid($period->to);

        $hotspots = ObservationPointService::hotspots($scores);
        $statuses = $this->mitigation->gridStatuses(array_column($hotspots, 'grid'));
        $hotspots = array_map(fn (array $row): array => [
            ...$row,
            'kelas_label' => GridRiskService::CLASS_LABELS[$row['kelas']],
            'status' => $statuses[$row['grid']],
            'status_label' => MitigationService::STATUS_LABELS[$statuses[$row['grid']]],
            'dekat_attractor' => isset($attractorsByGrid[$row['grid']]),
        ], $hotspots);

        $events = HistoriBirdstrike::query()
            ->when($period->from, fn ($query, $from) => $query->whereDate('tanggal_kejadian', '>=', $from->toDateString()))
            ->when($period->to, fn ($query, $to) => $query->whereDate('tanggal_kejadian', '<=', $to->toDateString()))
            ->latest('tanggal_kejadian')
            ->latest('id')
            ->get();
        $nearMisses = $events->where('jenis_kejadian', 'near_miss')->count();

        $mitigations = Mitigasi::query()
            ->when($period->from, fn ($query, $from) => $query->whereDate('tanggal', '>=', $from->toDateString()))
            ->when($period->to, fn ($query, $to) => $query->whereDate('tanggal', '<=', $to->toDateString()))
            ->count();

        $classCounts = array_count_values(array_column($scores, 'kelas'));

        return [
            'periode' => $period->label(),
            'dicetak' => now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i').' WIB',
            'logo' => $this->media->getInjourneyLogoPdfSrc(),
            'burung' => $birds,
            'kelas_grid' => array_map(
                fn (string $class): int => $classCounts[$class] ?? 0,
                array_combine(array_keys(GridRiskService::CLASS_LABELS), array_keys(GridRiskService::CLASS_LABELS))
            ),
            'hotspot' => $hotspots,
            'kejadian' => [
                'total' => $events->count(),
                'strike' => $events->count() - $nearMisses,
                'near_miss' => $nearMisses,
                'terbaru' => $events->take(self::MAX_EVENTS),
            ],
            'mitigasi' => $mitigations,
            'attractor' => collect($attractorsByGrid)->flatten(1)->pluck('attractor')->unique('id')->sortBy('nama')
                ->map(fn (Attractor $attractor): array => [
                    'nama' => $attractor->nama,
                    'jenis' => Attractor::JENIS[$attractor->jenis],
                    'grid' => implode(', ', $attractor->cakupan_grid),
                    'keterangan' => $attractor->keterangan,
                ])->values()->all(),
            'sorotan' => $this->highlights($birds, $hotspots),
        ];
    }

    public function buildPdf(StatistikPeriode $period): DomPdfWrapper
    {
        $payload = $this->payload($period);

        $pdf = Pdf::loadView('reports.ringkasan-pimpinan-pdf', ['ringkasan' => $payload])->setPaper('a4', 'portrait');
        $pdf->addInfo([
            'Title' => 'Ringkasan Pengendalian Satwa Liar - '.$payload['periode'],
            'Author' => 'WHMS InJourney Airports',
        ]);
        $pdf->render();
        $this->beritaAcaraPdf->attachPageFooterScript($pdf, 'WHMS InJourney Airports • Ringkasan '.$payload['periode'], 'Dicetak '.$payload['dicetak']);

        return $pdf;
    }

    public function filename(StatistikPeriode $period): string
    {
        return 'Ringkasan_WHMS_'.Str::slug(Str::before($period->label(), ' ('), '_').'.pdf';
    }

    /**
     * Kalimat kunci di awal dokumen; hanya dibuat dari data yang ada.
     *
     * @param  array{tren: list<array{label: string, observasi: int, burung: int}>, top_jenis: list<array{nama: string, jumlah: int, persen: float}>}  $birds
     * @param  list<array<string, mixed>>  $hotspots
     * @return list<string>
     */
    private function highlights(array $birds, array $hotspots): array
    {
        $number = fn (int|float $value, int $decimals = 0): string => number_format($value, $decimals, ',', '.');
        $highlights = [];

        if ($species = $birds['top_jenis'][0] ?? null) {
            $highlights[] = sprintf('Jenis terbanyak: %s, %s ekor (%s%% dari seluruh burung).', $species['nama'], $number($species['jumlah']), $number($species['persen'], 1));
        }

        $peak = collect($birds['tren'])->sortByDesc('burung')->first();
        if (count($birds['tren']) > 1 && $peak['burung'] > 0) {
            $highlights[] = sprintf('Periode paling ramai: %s, %s ekor dari %s laporan.', $peak['label'], $number($peak['burung']), $number($peak['observasi']));
        }

        if ($hotspots !== []) {
            $worst = $hotspots[0];
            $highlights[] = sprintf('Grid paling berisiko: %s dengan skor %s (%s).', $worst['grid'], $number($worst['skor'], 1), $worst['kelas_label']);

            $open = count(array_filter($hotspots, fn (array $row): bool => $row['status'] !== MitigationService::STATUS_HANDLED));
            $highlights[] = $open > 0
                ? sprintf('%d dari %d hotspot teratas masih perlu penanganan (belum ditangani atau burung muncul lagi).', $open, count($hotspots))
                : 'Seluruh hotspot teratas sudah ditangani.';
        }

        return $highlights;
    }
}
