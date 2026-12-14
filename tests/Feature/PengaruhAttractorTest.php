<?php

namespace Tests\Feature;

use App\Models\Attractor;
use App\Models\DetailSatwa;
use App\Models\Laporan;
use App\Models\PrediksiRisikoSlot;
use App\Models\User;
use App\Services\Risk\BirdstrikeProbabilityService;
use App\Services\Risk\GridRiskService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * PRD v2.1 FR-8.3: attractor aktif menaikkan skor zonasi dan warna peta di grid sekitarnya.
 */
class PengaruhAttractorTest extends TestCase
{
    use DatabaseTransactions;

    private const TANGGAL = '2019-03-10';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Http::fake();
        $this->travelTo(CarbonImmutable::parse(self::TANGGAL.' 06:40', config('whms_risk.zona_waktu')));
    }

    public function test_attractor_menaikkan_skor_grid_cakupan_dan_delapan_tetangganya(): void
    {
        Attractor::factory()->aktif('2019-01-01')->create(['cakupan_grid' => ['G-10']]);
        foreach (['G-10', 'F-11', 'G-12'] as $grid) {
            $this->createObservation($grid);
        }

        $scores = $this->scores();

        $this->assertSame(1.2, $scores['G-10']['w_attractor']);
        $this->assertSame(34.6, $scores['G-10']['skor']);
        $this->assertSame(GridRiskService::CLASS_VERY_HIGH, $scores['G-10']['kelas']);
        $this->assertSame(1.2, $scores['F-11']['w_attractor']);
        $this->assertSame(1.0, $scores['G-12']['w_attractor']);
        $this->assertSame(28.8, $scores['G-12']['skor']);
    }

    public function test_attractor_bertumpuk_tidak_melipatgandakan_bobot(): void
    {
        Attractor::factory()->aktif('2019-01-01')->create(['cakupan_grid' => ['G-10', 'G-11']]);
        Attractor::factory()->aktif('2019-01-01')->create(['cakupan_grid' => ['F-10']]);
        $this->createObservation('G-10');

        $this->assertSame(1.2, $this->scores()['G-10']['w_attractor']);
    }

    /**
     * Hari ini = 10 Maret 2019.
     *
     * @return array<string, array{0: string, 1: string|null, 2: string|null, 3: float}>
     */
    public static function attractorPeriods(): array
    {
        return [
            'masih aktif' => ['2019-01-01', null, '2019-03-10', 1.2],
            'ditangani hari ini' => ['2019-01-01', '2019-03-10', '2019-03-10', 1.0],
            'ditangani hari ini, periode sampai akhir tahun' => ['2019-01-01', '2019-03-10', '2019-12-31', 1.0],
            'ditangani hari ini, semua data' => ['2019-01-01', '2019-03-10', null, 1.0],
            'sudah ditangani, periode lampau saat masih aktif' => ['2019-01-01', '2019-03-10', '2019-02-28', 1.2],
            'belum ada pada periode lampau' => ['2019-03-05', null, '2019-02-28', 1.0],
        ];
    }

    #[DataProvider('attractorPeriods')]
    public function test_status_attractor_mengikuti_akhir_periode(string $since, ?string $until, ?string $periodEnd, float $weight): void
    {
        Attractor::factory()->aktif($since, $until)->create(['cakupan_grid' => ['G-10']]);
        $this->createObservation('G-10', '2019-02-10');

        $scores = app(GridRiskService::class)->scores(
            CarbonImmutable::parse('2019-02-01'),
            $periodEnd !== null ? CarbonImmutable::parse($periodEnd) : null,
        );

        // Tanpa batas akhir, laporan setelah 2019 ikut terhitung; yang diuji hanya bobot attractornya.
        $this->assertSame($weight, $scores['G-10']['w_attractor']);
    }

    public function test_peta_statistik_memakai_attractor_pada_periode_yang_dipilih(): void
    {
        Attractor::factory()->aktif('2019-01-01', '2019-03-01')->create(['cakupan_grid' => ['G-10']]);
        $this->createObservation('G-10', '2019-02-10');
        $admin = User::factory()->admin()->create();

        $february = $this->heatmapFor($admin, '2019-02', '2019-02');
        $untilMarch = $this->heatmapFor($admin, '2019-02', '2019-03');

        $this->assertSame(34.6, $february['G-10']['indeks']);
        $this->assertSame(28.8, $untilMarch['G-10']['indeks']);
        $this->assertGreaterThan($untilMarch['F-11']['indeks'], $february['F-11']['indeks']);
        $this->assertSame($untilMarch['G-12'], $february['G-12']);
    }

    public function test_layer_peta_dan_panel_grid_memuat_attractor_aktif_saja(): void
    {
        Attractor::factory()->aktif('2019-01-01')->create([
            'nama' => '<b>Kolam</b> Uji',
            'jenis' => 'wetland',
            'cakupan_grid' => ['G-10'],
            'foto' => 'uploads/attractor/uji.jpg',
        ]);
        Attractor::factory()->aktif('2019-01-01', '2019-02-01')->create(['nama' => 'Sawah Lama', 'cakupan_grid' => ['A-20']]);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.statistik'));

        $panel = $response->viewData('attractorPanel');
        $this->assertCount(9, $panel);
        $this->assertSame('Di grid ini', $panel['G-10'][0]['posisi']);
        $this->assertSame('Bersebelahan, di G-10', $panel['F-11'][0]['posisi']);
        $this->assertStringContainsString('/storage/uploads/attractor/', $panel['G-10'][0]['foto']);
        $response->assertSee('data-attractor-grid="G-10"', false);
        $response->assertSee('&lt;b&gt;Kolam&lt;/b&gt; Uji', false);
        $response->assertDontSee('<b>Kolam</b>', false);
        $response->assertDontSee('Sawah Lama');
    }

    public function test_peluang_bird_strike_tidak_dipengaruhi_attractor(): void
    {
        $this->createObservation('G-4');
        $service = app(BirdstrikeProbabilityService::class);
        $service->refresh();
        $before = $this->probabilities();

        Attractor::factory()->aktif('2019-01-01')->create(['cakupan_grid' => ['G-4']]);
        $service->refresh();

        $this->assertNotEmpty($before);
        $this->assertSame($before, $this->probabilities());
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function scores(): array
    {
        $date = CarbonImmutable::parse(self::TANGGAL);

        return app(GridRiskService::class)->scores($date, $date);
    }

    /**
     * @return array<string, array{indeks: float, kelas: string}>
     */
    private function heatmapFor(User $admin, string $from, string $to): array
    {
        $response = $this->actingAs($admin)->get(route('admin.statistik', [
            'time_filter' => 'custom',
            'dari' => $from,
            'sampai' => $to,
        ]));
        $response->assertOk();

        return $response->viewData('heatmapZonasi');
    }

    /**
     * @return array<int, mixed>
     */
    private function probabilities(): array
    {
        return PrediksiRisikoSlot::where('grid', 'G-4')
            ->whereDate('slot_mulai', self::TANGGAL)
            ->orderBy('slot_mulai')
            ->pluck('peluang')
            ->all();
    }

    private function createObservation(string $grid, string $date = self::TANGGAL): void
    {
        $laporan = Laporan::create([
            'user_id' => User::factory()->create()->id,
            'tanggal' => $date,
            'jam' => '06:30',
            'nama_petugas' => 'Petugas Uji',
            'unit_kerja' => 'Apron Movement Control (AMC)',
            'area_inspeksi' => 'Runway',
            'kondisi_cuaca' => 'Cerah',
            'grid_lokasi' => $grid,
            'status' => 'belum',
        ]);

        DetailSatwa::create([
            'laporan_id' => $laporan->id,
            'nama_satwa' => 'Burung Kuntul Kerbau',
            'jumlah' => 6,
            'grid' => $grid,
        ]);
    }
}
