<?php

namespace Tests\Feature;

use App\Models\DetailSatwa;
use App\Models\GridCell;
use App\Models\JenisSatwa;
use App\Models\Laporan;
use App\Models\User;
use App\Services\BeritaAcaraPdfService;
use App\Services\MonthlyLogbookPdfService;
use App\Services\Risk\BirdstrikeProbabilityService;
use App\Services\Risk\WhmpRiskMatrixService;
use Carbon\CarbonImmutable;
use Database\Seeders\RiskScoreBackfillSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * PRD v2.2 W2 dan T4: skor risiko laporan dan jam aktif burung mengikuti WHMP Juanda 2025.
 */
class MatriksRisikoWhmpTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Seluruh 25 sel Tabel 2.10 (hlm. 40).
     *
     * @return array<string, array{int, int, int, string}>
     */
    public static function matrixCells(): array
    {
        $rows = [
            5 => [[7, 'low_to_moderate'], [12, 'moderate'], [17, 'moderate_to_high'], [22, 'high'], [25, 'high']],
            4 => [[4, 'low'], [9, 'low_to_moderate'], [14, 'moderate'], [19, 'moderate_to_high'], [24, 'high']],
            3 => [[3, 'low'], [8, 'low_to_moderate'], [13, 'moderate'], [18, 'moderate_to_high'], [23, 'high']],
            2 => [[2, 'low'], [6, 'low_to_moderate'], [11, 'low_to_moderate'], [16, 'moderate_to_high'], [21, 'high']],
            1 => [[1, 'low'], [5, 'low'], [10, 'low_to_moderate'], [15, 'moderate'], [20, 'high']],
        ];
        $cells = [];
        foreach ($rows as $likelihood => $columns) {
            foreach ($columns as $index => [$score, $level]) {
                $impact = $index + 1;
                $cells["P{$likelihood} D{$impact}"] = [$likelihood, $impact, $score, $level];
            }
        }

        return $cells;
    }

    #[DataProvider('matrixCells')]
    public function test_skor_dan_kelas_sama_dengan_tabel_matriks_whmp(int $likelihood, int $impact, int $score, string $level): void
    {
        $this->assertSame($score, WhmpRiskMatrixService::score($likelihood, $impact));
        $this->assertSame($level, WhmpRiskMatrixService::classify($score));
    }

    /**
     * @return array<string, array{string, int, int, string}>
     */
    public static function speciesNames(): array
    {
        return [
            'spesies di Tabel 2.11' => ['Burung Cangak Abu', 5, 5, 'tabel'],
            'nama dengan tanda hubung' => ['Alap-alap Sapi', 2, 2, 'tabel'],
            'dara laut dibedakan per spesies' => ['Burung Dara Laut Sayap Putih', 4, 5, 'tabel'],
            'nama umum memakai anggota paling berisiko' => ['Burung Kuntul', 5, 4, 'kelompok'],
            'elang tikus bukan tikus' => ['Burung Elang Tikus', 1, 3, 'estimasi'],
            'kerak bukan kera' => ['Kerak Kerbau', 1, 4, 'estimasi'],
            'sanca bukan ular kecil' => ['Ular Sanca Kembang', 1, 5, 'estimasi'],
            'satwa tidak dikenal' => ['Satwa Uji Tak Dikenal', 1, 3, 'estimasi'],
        ];
    }

    #[DataProvider('speciesNames')]
    public function test_nilai_spesies_diambil_dari_whmp(string $name, int $likelihood, int $impact, string $source): void
    {
        $assessment = app(WhmpRiskMatrixService::class)->assess($name, CarbonImmutable::parse('2009-06-30'));

        $this->assertSame([$likelihood, $impact, $source], [$assessment['kemungkinan'], $assessment['dampak'], $assessment['sumber']]);
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function observedDays(): array
    {
        return ['10' => [10, 1], '11' => [11, 2], '50' => [50, 2], '51' => [51, 3], '100' => [100, 3], '101' => [101, 4], '200' => [200, 4], '201' => [201, 5]];
    }

    #[DataProvider('observedDays')]
    public function test_kemungkinan_mengikuti_jumlah_hari_teramati(int $days, int $level): void
    {
        $this->assertSame($level, WhmpRiskMatrixService::likelihoodFromDays($days));
    }

    public function test_hari_teramati_dihitung_per_tanggal_tanpa_data_demo(): void
    {
        for ($day = 1; $day <= 10; $day++) {
            $this->createLaporan(['tanggal' => "2009-06-{$day}"], 'Satwa Uji Tak Dikenal');
        }
        $this->createLaporan(['tanggal' => '2009-06-10'], 'Satwa Uji Tak Dikenal');
        $this->createLaporan(['tanggal' => '2008-01-01'], 'Satwa Uji Tak Dikenal');

        $service = fn (): WhmpRiskMatrixService => new WhmpRiskMatrixService;
        $this->assertSame(1, $service()->assess('Satwa Uji Tak Dikenal', CarbonImmutable::parse('2009-06-10'))['kemungkinan']);
        $this->assertSame(2, $service()->assess('Satwa Uji Tak Dikenal', CarbonImmutable::parse('2009-06-20'))['kemungkinan']);

        Laporan::where('tanggal', '2009-06-01')->update(['extra_data' => ['data_demo' => true]]);
        $this->assertSame(1, $service()->assess('Satwa Uji Tak Dikenal', CarbonImmutable::parse('2009-06-20'))['kemungkinan']);
    }

    public function test_laporan_memakai_satwa_dengan_skor_tertinggi(): void
    {
        $attributes = app(WhmpRiskMatrixService::class)->reportAttributes(['Burung Gereja', 'Burung Blekok Sawah', 'Kucing Liar']);

        $this->assertSame(22, $attributes['risk_score']);
        $this->assertSame('high', $attributes['risk_level']);
        $this->assertSame('Burung Blekok Sawah', $attributes['risk_detail']['satwa']);
        $this->assertSame('WHMP-2025', $attributes['risk_matrix']);
    }

    public function test_berita_acara_baru_menampilkan_rincian_whmp(): void
    {
        $laporan = $this->createLaporan(app(WhmpRiskMatrixService::class)->reportAttributes(['Biawak']), 'Biawak');

        $html = $this->renderSheet($laporan);

        $this->assertStringContainsString('Penilaian Risiko WHMP Juanda 2025', $html);
        $this->assertStringContainsString('MODERATE TO HIGH', $html);
        $this->assertStringContainsString('/25', $html);
        $this->assertStringContainsString('5 / 3', $html);
    }

    public function test_berita_acara_lama_tetap_memakai_skor_dan_rincian_lama(): void
    {
        $laporan = $this->createLaporan(['risk_score' => 12, 'risk_level' => 'kritis', 'area_inspeksi' => 'Runway'], 'Burung Cangak Abu', 8);

        $html = $this->renderSheet($laporan);

        $this->assertStringContainsString('Penilaian Risiko ICAO Doc 9137', $html);
        $this->assertStringContainsString('KRITIS', $html);
        $this->assertStringContainsString('/12', $html);
        $this->assertStringContainsString('3 × 4', $html);
    }

    public function test_detail_laporan_mengirim_teks_risiko_sesuai_matriksnya(): void
    {
        $admin = User::factory()->admin()->create();
        $baru = $this->createLaporan(app(WhmpRiskMatrixService::class)->reportAttributes(['Biawak']), 'Biawak');
        $lama = $this->createLaporan(['risk_score' => 9, 'risk_level' => 'tinggi'], 'Biawak');

        $this->actingAs($admin)->getJson(route('admin.laporan.detail', $baru->id))->assertJsonPath('risk_display.text', 'Moderate to High (17/25)');
        $this->actingAs($admin)->getJson(route('admin.laporan.detail', $lama->id))->assertJsonPath('risk_display.text', 'Tinggi (9/12)');
        $this->actingAs($baru->user)->getJson(route('laporan.detail.user', $baru->id))->assertJsonPath('data.risk_display.text', 'Moderate to High (17/25)');
    }

    public function test_antrean_verifikasi_mengurutkan_kedua_matriks_menurut_prioritas(): void
    {
        $name = 'Petugas Uji Antrean WHMP';
        foreach ([['low', 4], ['kritis', 12], ['moderate', 14], ['tinggi', 9], ['high', 22]] as [$level, $score]) {
            $this->createLaporan(['nama_petugas' => $name, 'risk_level' => $level, 'risk_score' => $score], 'Biawak');
        }

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.verifikasi', ['search' => $name]));

        $this->assertSame(['high', 'kritis', 'tinggi', 'moderate', 'low'], $response->viewData('laporans')->pluck('risk_level')->all());
    }

    public function test_kelas_yang_sama_diurutkan_menurut_lokasi_lalu_jumlah_ekor(): void
    {
        $name = 'Petugas Uji Urutan Lokasi';
        $reports = [
            'perimeter 40 ekor' => ['perimeter', 'high', 25, 40],
            'taxiway 5 ekor' => ['taxiway', 'high', 22, 5],
            'kelas rendah di runway' => ['runway', 'low', 5, 60],
            'runway 2 ekor' => ['runway', 'high', 25, 2],
            'runway 10 ekor' => ['runway', 'high', 22, 10],
        ];
        $labels = [];
        foreach ($reports as $label => [$zone, $level, $score, $count]) {
            $grid = GridCell::where('zona', $zone)->where('di_approach', false)->value('grid');
            $labels[$this->createLaporan(['nama_petugas' => $name, 'risk_level' => $level, 'risk_score' => $score], 'Burung Kuntul', $count, $grid)->id] = $label;
        }

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.verifikasi', ['search' => $name]));

        $this->assertSame(
            ['runway 10 ekor', 'runway 2 ekor', 'taxiway 5 ekor', 'perimeter 40 ekor', 'kelas rendah di runway'],
            $response->viewData('laporans')->map(fn (Laporan $laporan): string => $labels[$laporan->id])->all()
        );
    }

    public function test_buku_bulanan_tidak_mencampur_skala_skor_lama_dan_baru(): void
    {
        $this->createLaporan(['risk_score' => 25, 'risk_level' => 'high', 'risk_matrix' => 'WHMP-2025'], 'Burung Cangak Abu');
        $this->createLaporan(['tanggal' => '2009-04-11', 'risk_score' => 9, 'risk_level' => 'tinggi'], 'Burung Gereja');
        $this->createLaporan(['risk_score' => 1, 'risk_level' => 'rendah'], 'Burung Gereja');

        $mixed = $this->monthlyStatistics(3);
        $this->assertSame([25.0, 25], [$mixed['kpi']['avg_risk_score'], $mixed['kpi']['risk_scale']]);
        $this->assertSame([1, 1], [$mixed['risk_breakdown']['high']['count'], $mixed['risk_breakdown']['rendah']['count']]);

        $onlyLegacy = $this->monthlyStatistics(4);
        $this->assertSame(12, $onlyLegacy['kpi']['risk_scale']);
        $this->assertArrayNotHasKey('high', $onlyLegacy['risk_breakdown']);
    }

    public function test_penilaian_ulang_tidak_mengubah_berita_acara_tervalidasi(): void
    {
        $validated = $this->createLaporan(['risk_score' => 9, 'risk_level' => 'tinggi'], 'Burung Cangak Abu');
        $validated->forceFill(['validated_at' => now()])->save();
        $open = $this->createLaporan(['risk_score' => 9, 'risk_level' => 'tinggi'], 'Burung Cangak Abu');

        $this->seed(RiskScoreBackfillSeeder::class);

        $this->assertSame(['tinggi', 9], [$validated->fresh()->risk_level, $validated->fresh()->risk_score]);
        $this->assertSame(['high', 25], [$open->fresh()->risk_level, $open->fresh()->risk_score]);
    }

    /**
     * @return array<string, array{int, bool}>
     */
    public static function activeHours(): array
    {
        return ['04' => [4, false], '05' => [5, true], '08 (kuntul)' => [8, true], '09 (blekok)' => [9, true], '10' => [10, false], '16' => [16, true], '17' => [17, true], '18' => [18, false]];
    }

    #[DataProvider('activeHours')]
    public function test_jam_aktif_mencakup_pergerakan_burung_di_whmp(int $hour, bool $active): void
    {
        $this->assertSame($active, BirdstrikeProbabilityService::isActiveHour($hour));
    }

    public function test_migrasi_jam_puncak_tidak_menimpa_perubahan_admin(): void
    {
        JenisSatwa::query()->delete();
        $default = JenisSatwa::create(['nama' => 'Burung Kuntul Kerbau', 'jam_puncak' => '07:00 - 10:00 WIB & 15:00 - 17:00 WIB']);
        $empty = JenisSatwa::create(['nama' => 'Burung Cangak Abu']);
        $edited = JenisSatwa::create(['nama' => 'Burung Blekok Sawah', 'jam_puncak' => '05:30 - 07:00 WIB']);

        (require database_path('migrations/2026_12_13_025812_sesuaikan_jam_puncak_satwa_whmp.php'))->up();

        $this->assertSame('08:00 - 10:00 WIB & 16:30 - 17:30 WIB', $default->fresh()->jam_puncak);
        $this->assertSame('06:00 - 08:00 WIB & 16:30 - 17:30 WIB', $empty->fresh()->jam_puncak);
        $this->assertSame('05:30 - 07:00 WIB', $edited->fresh()->jam_puncak);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createLaporan(array $attributes, string $species, int $count = 2, string $grid = 'A-1'): Laporan
    {
        $laporan = Laporan::create([
            'user_id' => User::factory()->create()->id,
            'nama_petugas' => 'Petugas Uji',
            'tanggal' => '2009-03-11',
            'jam' => '08:00:00',
            'kondisi_cuaca' => 'Cerah',
            'unit_kerja' => 'Apron Movement Control (AMC)',
            'area_inspeksi' => 'Perimeter',
            'grid_lokasi' => $grid,
            'status' => 'belum',
            ...$attributes,
        ]);
        DetailSatwa::create(['laporan_id' => $laporan->id, 'nama_satwa' => $species, 'jumlah' => $count, 'grid' => $grid]);

        return $laporan;
    }

    private function renderSheet(Laporan $laporan): string
    {
        return view('reports.partials.berita-acara-sheet', ['ba' => app(BeritaAcaraPdfService::class)->buildPayload($laporan->fresh())])->render();
    }

    /**
     * @return array<string, mixed>
     */
    private function monthlyStatistics(int $month): array
    {
        return app(MonthlyLogbookPdfService::class)->buildBundlePayload($month, 2009)['stats'];
    }
}
