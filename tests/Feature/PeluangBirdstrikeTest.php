<?php

namespace Tests\Feature;

use App\Models\CuacaSnapshot;
use App\Models\DetailSatwa;
use App\Models\HistoriBirdstrike;
use App\Models\KepadatanPenerbangan;
use App\Models\Laporan;
use App\Models\MasterAlatDispersal;
use App\Models\Pengaturan;
use App\Models\PrediksiRisikoSlot;
use App\Models\TindakanPengusiran;
use App\Models\User;
use App\Services\Risk\BirdstrikeBacktestService;
use App\Services\Risk\BirdstrikeProbabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * PRD v2.1 F2: peluang bird strike per grid per slot 30 menit dengan rumus logistik Pak Bagus.
 */
class PeluangBirdstrikeTest extends TestCase
{
    use DatabaseTransactions;

    private const ACUAN = '2019-03-10 06:40:00';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    /**
     * Contoh tabel PRD §7.2 (burung kecil).
     *
     * @return array<string, array{0: array<string, float>, 1: float, 2: string}>
     */
    public static function prdExamples(): array
    {
        return [
            'tanpa burung, hujan, angin silang 15 kt, 15 gerakan' => [['hujan' => 1, 'angin' => 1.5, 'traffic' => 1.5, 'kawanan' => 0, 'pengusiran' => 0, 'jam' => 1], 0.0392, 'rendah'],
            '20 ekor jauh dari runway' => [['hujan' => 0, 'angin' => 0, 'traffic' => 1, 'kawanan' => log(3), 'pengusiran' => 0, 'jam' => 1], 0.0531, 'rendah'],
            '2 ekor dekat runway' => [['hujan' => 0, 'angin' => 0, 'traffic' => 1, 'kawanan' => log(7), 'pengusiran' => 0, 'jam' => 1], 0.1341, 'sedang'],
            '6 ekor dekat runway' => [['hujan' => 0, 'angin' => 0, 'traffic' => 1, 'kawanan' => log(19), 'pengusiran' => 0, 'jam' => 1], 0.3392, 'tinggi'],
            '6 ekor sudah diusir' => [['hujan' => 0, 'angin' => 0, 'traffic' => 1, 'kawanan' => log(19), 'pengusiran' => 1, 'jam' => 1], 0.2032, 'sedang'],
        ];
    }

    /**
     * @param  array{hujan: float, angin: float, traffic: float, kawanan: float, pengusiran: float, jam: float}  $x
     */
    #[DataProvider('prdExamples')]
    public function test_rumus_logistik_menghasilkan_contoh_prd(array $x, float $probability, string $category): void
    {
        $result = BirdstrikeProbabilityService::evaluate($x);

        $this->assertSame($probability, $result['peluang']);
        $this->assertSame($category, $result['kategori']);
        $this->assertSame(-5.0, $result['kontribusi']['konstanta']);
        $this->assertEqualsWithDelta($result['logit'], array_sum($result['kontribusi']), 0.001);
    }

    /**
     * @return array<string, array{0: float, 1: string}>
     */
    public static function categoryBoundaries(): array
    {
        return [
            'di bawah 0,10' => [0.0999, 'rendah'],
            'tepat 0,10' => [0.10, 'sedang'],
            'tepat 0,25' => [0.25, 'sedang'],
            'di atas 0,25' => [0.2501, 'tinggi'],
        ];
    }

    #[DataProvider('categoryBoundaries')]
    public function test_kategori_mengikuti_ambang_pak_bagus(float $probability, string $category): void
    {
        $this->assertSame($category, BirdstrikeProbabilityService::categorize($probability));
    }

    /**
     * @return array<string, array{0: float|null, 1: float}>
     */
    public static function rainAmounts(): array
    {
        return [
            'tanpa data' => [null, 0.0],
            'gerimis sangat tipis' => [0.05, 0.0],
            'hujan ringan' => [2.0, 1.0],
            'hujan lebat' => [15.0, 0.0],
        ];
    }

    #[DataProvider('rainAmounts')]
    public function test_variabel_hujan_hanya_untuk_hujan_ringan_sampai_sedang(?float $millimeters, float $indicator): void
    {
        $this->assertSame($indicator, BirdstrikeProbabilityService::rainIndicator($millimeters));
    }

    public function test_enam_ekor_dekat_threshold_rwy_10_pada_jam_aktif_menjadi_tinggi(): void
    {
        $this->createTraffic('2019-03-10', 6, 10);
        $this->createObservation('G-4', 'Burung Layang-layang Api', 6, '06:30');

        $rows = $this->predictAt(self::ACUAN);

        $this->assertSame(0.3392, $rows['2019-03-10 06:30:00']['G-4']['peluang']);
        $this->assertSame('tinggi', $rows['2019-03-10 06:30:00']['G-4']['kategori']);
        $this->assertSame('10', $rows['2019-03-10 06:30:00']['G-4']['runway']);
        $this->assertSame('rendah', $rows['2019-03-10 06:30:00']['L-29']['kategori']);
        $this->assertCount(7, $rows);
    }

    /**
     * Kriteria penerimaan PRD v2.1 §9 dengan geometri terkalibrasi: G-7 (approach) dan G-8 (sel threshold RWY 10).
     */
    public function test_enam_ekor_di_grid_threshold_hasil_kalibrasi_tetap_tinggi(): void
    {
        $this->createTraffic('2019-03-10', 6, 10);
        $this->createObservation('G-7', 'Burung Layang-layang Api', 6, '06:30');
        $this->createObservation('G-8', 'Burung Layang-layang Api', 6, '06:30');

        $slot = $this->predictAt(self::ACUAN)['2019-03-10 06:30:00'];

        $this->assertGreaterThan(0.25, $slot['G-7']['peluang']);
        $this->assertGreaterThan(0.25, $slot['G-8']['peluang']);
    }

    public function test_temuan_di_luar_jendela_30_menit_dan_bukan_burung_diabaikan(): void
    {
        $this->createObservation('G-4', 'Burung Layang-layang Api', 6, '06:05');
        $this->createObservation('G-4', 'Biawak Air', 6, '06:35');

        $rows = $this->predictAt(self::ACUAN);

        $this->assertSame(0.0, $rows['2019-03-10 06:30:00']['G-4']['variabel']['kawanan']);
    }

    public function test_pengusiran_30_menit_terakhir_menurunkan_peluang_grid_itu(): void
    {
        $this->createTraffic('2019-03-10', 6, 10);
        $this->createObservation('G-4', 'Burung Layang-layang Api', 6, '06:30');
        TindakanPengusiran::factory()->create(['grid' => 'G-4', 'waktu' => '2019-03-10 06:35:00']);

        $rows = $this->predictAt(self::ACUAN);

        $this->assertSame(0.2032, $rows['2019-03-10 06:30:00']['G-4']['peluang']);
        $this->assertSame(-0.7, $rows['2019-03-10 06:30:00']['G-4']['kontribusi']['pengusiran']);
        $this->assertSame(1.0, $rows['2019-03-10 07:00:00']['G-4']['variabel']['pengusiran']);
        $this->assertSame(0.0, $rows['2019-03-10 07:30:00']['G-4']['variabel']['pengusiran']);
    }

    public function test_kawanan_meluruh_setengah_tiap_60_menit_pada_slot_ke_depan(): void
    {
        $this->createObservation('G-4', 'Burung Layang-layang Api', 6, '06:30');

        $rows = $this->predictAt('2019-03-10 06:30:00');

        $this->assertSame(round(log(1 + 18), 4), $rows['2019-03-10 06:30:00']['G-4']['variabel']['kawanan']);
        $this->assertSame(round(log(1 + 9), 4), $rows['2019-03-10 07:30:00']['G-4']['variabel']['kawanan']);
        $this->assertGreaterThan($rows['2019-03-10 09:30:00']['G-4']['peluang'], $rows['2019-03-10 07:30:00']['G-4']['peluang']);
    }

    public function test_traffic_tanpa_data_jam_itu_memakai_rata_rata_empat_minggu_terakhir_yang_ada(): void
    {
        $this->createTraffic('2019-03-01', 7, 20);
        $this->createTraffic('2019-02-25', 7, 10);
        $this->createTraffic('2019-01-01', 7, 100);

        $rows = $this->predictAt(self::ACUAN);

        $this->assertSame(1.5, $rows['2019-03-10 07:00:00']['G-4']['variabel']['traffic']);
    }

    public function test_slot_sekarang_memakai_snapshot_dan_slot_depan_memakai_prakiraan(): void
    {
        CuacaSnapshot::create(['waktu' => '2019-03-10 06:30:00', 'hujan_mm' => 0, 'angin_silang_kt' => 15, 'sumber' => 'Open-Meteo']);
        Http::fake(['api.open-meteo.com/*' => Http::response(['hourly' => [
            'time' => ['2019-03-10T06:00', '2019-03-10T07:00'],
            'precipitation' => [0, 2.0],
            'wind_speed_10m' => [0, 10],
            'wind_direction_10m' => [100, 190],
        ]])]);

        $rows = $this->predictAt(self::ACUAN, withForecast: true);

        $now = $rows['2019-03-10 06:30:00']['G-4'];
        $next = $rows['2019-03-10 07:00:00']['G-4'];
        $this->assertSame(BirdstrikeProbabilityService::WEATHER_SNAPSHOT, $now['sumber_cuaca']);
        $this->assertSame(1.5, $now['variabel']['angin']);
        $this->assertSame(BirdstrikeProbabilityService::WEATHER_FORECAST, $next['sumber_cuaca']);
        $this->assertSame(1.0, $next['variabel']['hujan']);
        $this->assertSame(1.0, $next['variabel']['angin']);
    }

    public function test_cuaca_netral_bila_open_meteo_gagal(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response('gangguan', 500)]);

        $rows = $this->predictAt(self::ACUAN, withForecast: true);

        $this->assertSame(BirdstrikeProbabilityService::WEATHER_MISSING, $rows['2019-03-10 07:00:00']['G-4']['sumber_cuaca']);
        $this->assertSame(0.0, $rows['2019-03-10 07:00:00']['G-4']['variabel']['hujan']);
        $this->assertSame(0.0, $rows['2019-03-10 07:00:00']['G-4']['variabel']['angin']);
    }

    public function test_hasil_sama_untuk_input_sama(): void
    {
        $this->createObservation('G-4', 'Burung Kuntul Kerbau', 4, '06:30');

        $this->assertSame($this->predictAt(self::ACUAN), $this->predictAt(self::ACUAN));
    }

    public function test_laporan_baru_langsung_menghitung_ulang_peluang(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-20 06:20', config('whms_risk.zona_waktu')));
        PrediksiRisikoSlot::query()->delete();

        $this->actingAs(User::factory()->create(['role' => 'pegawai']))
            ->post(route('laporan.store'), $this->laporanPayload())
            ->assertRedirect(route('user.berita-acara'));

        $this->assertSame(348 * 7, PrediksiRisikoSlot::count());
        $row = PrediksiRisikoSlot::where('slot_mulai', '2026-11-20 06:00:00')->where('grid', 'G-4')->sole();
        $this->assertGreaterThan(0, $row->variabel['kawanan']);
    }

    public function test_aksi_cepat_mencatat_pengusiran_dan_menurunkan_risiko_slot_berikutnya(): void
    {
        $this->travelTo(CarbonImmutable::parse('2019-03-10 06:40', config('whms_risk.zona_waktu')));
        $this->createObservation('G-4', 'Burung Layang-layang Api', 6, '06:30');
        $service = app(BirdstrikeProbabilityService::class);
        $service->refresh();
        $before = PrediksiRisikoSlot::where('slot_mulai', '2019-03-10 07:00:00')->where('grid', 'G-4')->value('peluang');
        $admin = User::factory()->admin()->create();
        $patrol = MasterAlatDispersal::query()->aktif()->where('nama_alat', 'like', '%Patroli%')->firstOrFail();

        $this->actingAs($admin)->from(route('admin.ai.peluang.index', ['grid' => 'G-4']))->post(route('pengusiran.store'), [
            'alat_id' => $patrol->id,
            'grid' => 'G-4',
            'waktu' => '2019-03-10 06:40:00',
            'keterangan' => 'Aksi cepat dari panel peluang bird strike',
        ])->assertRedirect(route('admin.ai.peluang.index', ['grid' => 'G-4']));

        $this->assertDatabaseHas('tindakan_pengusiran', ['grid' => 'G-4', 'alat_id' => $patrol->id, 'user_id' => $admin->id]);
        $after = PrediksiRisikoSlot::where('slot_mulai', '2019-03-10 07:00:00')->where('grid', 'G-4')->value('peluang');
        $this->assertLessThan($before, $after);
    }

    public function test_halaman_peluang_menampilkan_heatmap_faktor_timeline_dan_aksi_cepat(): void
    {
        $this->travelTo(CarbonImmutable::parse('2019-03-10 06:40', config('whms_risk.zona_waktu')));
        $this->createObservation('G-4', 'Burung Layang-layang Api', 6, '06:30');
        app(BirdstrikeProbabilityService::class)->refresh();

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.ai.peluang.index'));

        $response->assertOk();
        $response->assertSee('Slot sekarang 06:30–07:00 WIB');
        $response->assertSee('data-grid="G-4" data-kategori="tinggi"', false);
        $response->assertViewHas('selectedGrid', 'G-4');
        $response->assertSee('data-variabel="kawanan"', false);
        $response->assertSee('data-runway="10"', false);
        $response->assertSee('data-aksi="patroli"', false);
        $response->assertSee('Koordinasi ATC untuk runway inspection');
        Http::assertNothingSent();
    }

    public function test_narasi_memakai_gemini_dengan_angka_dari_rumus(): void
    {
        $this->travelTo(CarbonImmutable::parse('2019-03-10 06:40', config('whms_risk.zona_waktu')));
        $this->createObservation('G-4', 'Burung Layang-layang Api', 6, '06:30');
        app(BirdstrikeProbabilityService::class)->refresh();
        config(['services.gemini.key' => 'test_key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => json_encode(['narasi' => 'Prioritaskan Grid G-4 dekat RWY 10.'])]]]]],
        ])]);

        $response = $this->actingAs(User::factory()->admin()->create())->getJson(route('admin.ai.peluang.narasi'));

        $response->assertOk()->assertJson(['teks' => 'Prioritaskan Grid G-4 dekat RWY 10.', 'sumber' => 'gemini']);
        Http::assertSent(function ($request): bool {
            $prompt = $request['contents'][0]['parts'][0]['text'];

            return str_contains($prompt, '"grid":"G-4"') && str_contains($prompt, '"kategori":"tinggi"');
        });
    }

    public function test_narasi_memakai_template_bila_gemini_gagal(): void
    {
        $this->travelTo(CarbonImmutable::parse('2019-03-10 06:40', config('whms_risk.zona_waktu')));
        $this->createObservation('G-4', 'Burung Layang-layang Api', 6, '06:30');
        app(BirdstrikeProbabilityService::class)->refresh();
        config(['services.gemini.key' => 'test_key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'quota']], 400)]);

        $response = $this->actingAs(User::factory()->admin()->create())->getJson(route('admin.ai.peluang.narasi'));

        $response->assertOk()->assertJson(['sumber' => 'template']);
        $this->assertStringContainsString('Grid G-4', $response->json('teks'));
    }

    public function test_narasi_tanpa_kunci_gemini_tidak_memanggil_api(): void
    {
        $this->travelTo(CarbonImmutable::parse('2019-03-10 06:40', config('whms_risk.zona_waktu')));
        $this->createObservation('G-4', 'Burung Layang-layang Api', 6, '06:30');
        app(BirdstrikeProbabilityService::class)->refresh();
        config(['services.gemini.key' => '']);

        $this->actingAs(User::factory()->admin()->create())->getJson(route('admin.ai.peluang.narasi'))
            ->assertOk()->assertJson(['sumber' => 'template']);
        Http::assertNothingSent();
    }

    public function test_pegawai_tidak_bisa_meminta_narasi(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pegawai']))
            ->getJson(route('admin.ai.peluang.narasi'))
            ->assertForbidden();
    }

    public function test_uji_balik_menghitung_peringkat_dan_jeda_alarm_kejadian(): void
    {
        $this->createObservation('G-4', 'Burung Layang-layang Api', 6, '06:30');
        HistoriBirdstrike::factory()->create(['tanggal_kejadian' => '2019-03-10', 'jam_kejadian' => '06:50', 'grid' => 'G-4']);

        $result = app(BirdstrikeBacktestService::class)->run(CarbonImmutable::parse('2019-03-01'), 1440);

        $this->assertSame(1, $result['kejadian_diuji']);
        $this->assertSame(100.0, $result['persen_top10']);
        $this->assertSame(20.0, $result['median_jeda_menit']);
        $this->assertSame(0, $result['alarm_palsu']);
        Http::assertNothingSent();
    }

    public function test_uji_balik_menghitung_alarm_palsu_dan_melewati_kejadian_tanpa_grid(): void
    {
        $this->createObservation('G-4', 'Burung Layang-layang Api', 20, '11:50', '2019-03-11');
        HistoriBirdstrike::factory()->create(['tanggal_kejadian' => '2019-03-20', 'jam_kejadian' => '09:00', 'grid' => null]);

        $result = app(BirdstrikeBacktestService::class)->run(CarbonImmutable::parse('2019-03-01'), 720);

        $this->assertSame(1, $result['alarm_palsu']);
        $this->assertSame(744.0, $result['jam_diuji']);
        $this->assertSame(1, $result['kejadian_dilewati']);
        $this->assertNull($result['persen_top10']);
        $this->assertNull($result['median_jeda_menit']);
    }

    public function test_perintah_uji_balik_menyimpan_hasil_dan_tampil_di_halaman_peluang(): void
    {
        $this->travelTo(CarbonImmutable::parse('2019-03-10 06:40', config('whms_risk.zona_waktu')));
        $this->createObservation('G-4', 'Burung Layang-layang Api', 6, '06:30');
        HistoriBirdstrike::factory()->create(['tanggal_kejadian' => '2019-03-10', 'jam_kejadian' => '06:50', 'grid' => 'G-4']);
        Pengaturan::query()->where('kunci', 'like', Pengaturan::UJI_BALIK_PREFIX.'%')->delete();

        $this->artisan('birdstrike:uji-balik', ['bulan' => '2019-03', '--langkah' => 1440])->assertSuccessful();

        $this->assertEquals(100, Pengaturan::value(Pengaturan::UJI_BALIK_PREFIX.'2019-03')['persen_top10']);
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.ai.peluang.index'))
            ->assertOk()
            ->assertSee('Uji balik bulan 2019-03')
            ->assertSee('data-metrik="top10">100,00%', false);
    }

    public function test_perintah_uji_balik_menolak_format_bulan_salah(): void
    {
        $this->artisan('birdstrike:uji-balik', ['bulan' => '03-2019'])->assertExitCode(Command::INVALID);
    }

    public function test_simulasi_waktu_lampau_tidak_mengubah_hasil_tersimpan(): void
    {
        $this->createObservation('G-4', 'Burung Layang-layang Api', 6, '06:30');
        app(BirdstrikeProbabilityService::class)->refresh();
        $storedAt = PrediksiRisikoSlot::query()->value('waktu_acuan');

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.ai.peluang.index', ['waktu' => '2019-03-10T06:40']));

        $response->assertOk();
        $response->assertSee('Simulasi');
        $response->assertViewHas('selectedGrid', 'G-4');
        $response->assertDontSee('data-aksi="patroli"', false);
        $this->assertEquals($storedAt, PrediksiRisikoSlot::query()->value('waktu_acuan'));
    }

    public function test_pegawai_tidak_bisa_membuka_halaman_peluang_admin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pegawai']))
            ->get(route('admin.ai.peluang.index'))
            ->assertRedirect(route('user.dashboard'));
    }

    public function test_dashboard_pegawai_menampilkan_grid_peluang_tertinggi(): void
    {
        $this->travelTo(CarbonImmutable::parse('2019-03-10 06:40', config('whms_risk.zona_waktu')));
        $this->createObservation('G-4', 'Burung Layang-layang Api', 6, '06:30');
        app(BirdstrikeProbabilityService::class)->refresh();

        $response = $this->actingAs(User::factory()->create(['role' => 'pegawai']))->get(route('user.dashboard'));

        $response->assertOk();
        $response->assertSee('Peluang Bird Strike Sekarang');
        $response->assertViewHas('peluangSekarang', fn (array $peluang): bool => $peluang['grid'][0]['grid'] === 'G-4');
    }

    public function test_perintah_terjadwal_menyimpan_peluang_semua_grid(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response(['hourly' => ['time' => []]])]);

        $this->artisan('birdstrike:hitung-peluang')->assertExitCode(Command::SUCCESS);

        $this->assertSame(348 * 7, PrediksiRisikoSlot::count());
    }

    /**
     * @return array<string, array<string, array<string, mixed>>> slot_mulai => grid => baris
     */
    private function predictAt(string $reference, bool $withForecast = false): array
    {
        $result = app(BirdstrikeProbabilityService::class)->predict(CarbonImmutable::parse($reference), $withForecast);

        return collect($result['baris'])
            ->groupBy('slot_mulai')
            ->map(fn ($rows) => $rows->keyBy('grid')->all())
            ->all();
    }

    private function createTraffic(string $date, int $hour, int $movements): void
    {
        KepadatanPenerbangan::create(['tanggal' => $date, 'jam' => $hour, 'jumlah_pergerakan' => $movements]);
    }

    private function createObservation(string $grid, string $species, int $count, string $time, string $date = '2019-03-10'): void
    {
        $laporan = Laporan::create([
            'user_id' => User::factory()->create()->id,
            'tanggal' => $date,
            'jam' => $time,
            'nama_petugas' => 'Petugas Uji',
            'unit_kerja' => 'Apron Movement Control (AMC)',
            'area_inspeksi' => 'Runway',
            'kondisi_cuaca' => 'Cerah',
            'grid_lokasi' => $grid,
            'status' => 'belum',
        ]);

        DetailSatwa::create(['laporan_id' => $laporan->id, 'nama_satwa' => $species, 'jumlah' => $count, 'grid' => $grid]);
    }

    /**
     * @return array<string, mixed>
     */
    private function laporanPayload(): array
    {
        return [
            'tanggal' => '2026-11-20',
            'jam' => '06:15',
            'nama_petugas' => 'Petugas AMC Lapangan',
            'unit_kerja' => 'Apron Movement Control (AMC)',
            'area_inspeksi' => 'Runway',
            'grid_lokasi' => 'G-4',
            'kondisi_cuaca' => 'Cerah',
            'tanda_tangan' => 'data:image/png;base64,sample_signature_data_for_test_1234567890',
            'satwa' => [['nama' => 'Burung Kuntul', 'lokasi' => [['grid' => 'G-4', 'jumlah' => 6]]]],
            'kondisi_apron' => 'Kering',
            'tindak_lanjut' => 'Telah ditangani',
            'detail_pengusiran' => 'Sirene patroli',
        ];
    }
}
