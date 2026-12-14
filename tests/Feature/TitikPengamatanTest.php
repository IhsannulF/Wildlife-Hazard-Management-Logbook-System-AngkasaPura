<?php

namespace Tests\Feature;

use App\Models\DetailSatwa;
use App\Models\Laporan;
use App\Models\TitikPengamatan;
use App\Models\User;
use App\Services\Risk\GridRiskService;
use App\Services\Risk\ObservationPointService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * PRD v2.1 F3: titik pengamatan P1–P9, pilihan titik di form, prioritas kunjungan, hotspot & coldspot.
 */
class TitikPengamatanTest extends TestCase
{
    use DatabaseTransactions;

    private const TANGGAL = '2019-03-10';

    public function test_laporan_tanpa_pilihan_titik_memakai_titik_yang_mencakup_grid(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai']);

        $this->actingAs($pegawai)->post(route('laporan.store'), $this->laporanPayload('G-4'))
            ->assertRedirect(route('user.berita-acara'));

        $this->assertSame('P1', Laporan::where('user_id', $pegawai->id)->sole()->titikPengamatan->kode);
    }

    public function test_laporan_menyimpan_titik_pilihan_petugas_walau_bukan_yang_terdekat(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai']);
        $p9 = $this->point('P9');

        $this->actingAs($pegawai)->post(route('laporan.store'), $this->laporanPayload('G-4', ['titik_pengamatan_id' => $p9->id]))
            ->assertSessionHasNoErrors();

        $this->assertSame($p9->id, Laporan::where('user_id', $pegawai->id)->sole()->titik_pengamatan_id);
    }

    public function test_laporan_dengan_titik_nonaktif_ditolak(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai']);
        $inactive = TitikPengamatan::factory()->inactive()->create();

        $this->actingAs($pegawai)->post(route('laporan.store'), $this->laporanPayload('G-4', ['titik_pengamatan_id' => $inactive->id]))
            ->assertSessionHasErrors('titik_pengamatan_id');

        $this->assertDatabaseMissing('laporan', ['user_id' => $pegawai->id]);
    }

    public function test_sinkron_offline_mengisi_titik_dari_grid_laporan(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai']);
        $payload = $this->laporanPayload('G-26');

        $this->actingAs($pegawai)->postJson(route('laporan.syncOffline'), [
            'offline_sync_id' => 'uji-titik-'.uniqid(),
            'payload' => $payload,
        ])->assertOk();

        $this->assertSame('P4', Laporan::where('user_id', $pegawai->id)->sole()->titikPengamatan->kode);
    }

    public function test_grid_di_luar_semua_cakupan_memakai_titik_dengan_pusat_terdekat(): void
    {
        $this->assertSame('P1', app(ObservationPointService::class)->nearestFor('A-1')?->kode);
        $this->assertSame('P9', app(ObservationPointService::class)->nearestFor('d-29')?->kode);
        $this->assertNull(app(ObservationPointService::class)->nearestFor('Z-99'));
    }

    public function test_titik_yang_mencakup_grid_didahulukan_dari_pusat_terdekat(): void
    {
        $farPoint = TitikPengamatan::factory()->create(['grid' => 'L-1', 'cakupan_grid' => ['A-29']]);

        $this->assertSame($farPoint->id, app(ObservationPointService::class)->nearestFor('A-29')?->id);
    }

    public function test_prioritas_menaikkan_titik_dengan_kawanan_dekat_threshold_ke_urutan_teratas(): void
    {
        $this->createObservation('G-4', 'Burung Kuntul Kerbau', 6);
        $this->createObservation('K-18', 'Burung Layang-layang Api', 2);

        $priorities = app(ObservationPointService::class)->priorities($this->scoresForTestDate());

        $this->assertSame('P1', $priorities[0]['titik']->kode);
        $this->assertSame(GridRiskService::CLASS_VERY_HIGH, $priorities[0]['kelas']);
        $this->assertSame('G-4', $priorities[0]['grid_terburuk']);
        $this->assertSame('P8', $priorities[1]['titik']->kode);
        $this->assertSame(GridRiskService::CLASS_LOW, $priorities[1]['kelas']);
        $this->assertNull($priorities[2]['kelas']);
        $this->assertSame(range(1, count($priorities)), array_column($priorities, 'peringkat'));
    }

    public function test_enam_ekor_burung_kecil_di_threshold_rwy_10_menaikkan_p1_ke_urutan_teratas(): void
    {
        $this->createObservation('G-8', 'Burung Layang-layang Api', 6);
        $this->createObservation('K-18', 'Burung Layang-layang Api', 6);

        $this->assertSame('P1', app(ObservationPointService::class)->priorities($this->scoresForTestDate())[0]['titik']->kode);
    }

    public function test_dashboard_pegawai_menampilkan_kunjungi_hari_ini_dari_temuan_terkini(): void
    {
        $this->travelTo(CarbonImmutable::parse(self::TANGGAL.' 09:00', config('whms_risk.zona_waktu')));
        $this->createObservation('G-26', 'Burung Kuntul Kerbau', 6);
        $this->createObservation('G-4', 'Burung Kuntul Kerbau', 9, '2019-01-05');

        $response = $this->actingAs(User::factory()->create(['role' => 'pegawai']))->get(route('user.dashboard'));

        $response->assertOk();
        $response->assertSee('Kunjungi Hari Ini');
        $response->assertViewHas('kunjungiHariIni', fn (array $rows): bool => $rows[0]['titik']->kode === 'P4' && $rows[1]['kelas'] === null);
    }

    public function test_hotspot_dan_coldspot_mengurutkan_grid_terpantau_menurut_skor(): void
    {
        $this->createObservation('G-10', 'Burung Kuntul Kerbau', 6);
        $this->createObservation('E-10', 'Burung Pecuk Padi', 4);
        $this->createObservation('A-15', 'Burung Layang-layang Api', 2);
        $scores = $this->scoresForTestDate();

        $this->assertSame(['G-10', 'E-10', 'A-15'], array_column(ObservationPointService::hotspots($scores), 'grid'));
        $this->assertSame(['G-10'], array_column(ObservationPointService::hotspots($scores, 1), 'grid'));
        $this->assertSame(['A-15', 'E-10', 'G-10'], array_column(ObservationPointService::coldspots($scores), 'grid'));
    }

    public function test_halaman_statistik_menampilkan_marker_titik_dan_top_10_hotspot(): void
    {
        $this->createObservation('G-4', 'Burung Kuntul Kerbau', 6);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.statistik', [
            'time_filter' => 'year',
            'tahun' => 2019,
        ]));

        $response->assertOk();
        $response->assertSee('data-titik="P1"', false);
        $response->assertSee('Top 10 Hotspot (Skor Zonasi Tertinggi)');
        $response->assertSee('6 ekor • S 36,0');
        $response->assertViewHas('prioritasTitik', fn (array $rows): bool => $rows[0]['titik']->kode === 'P1');
        $response->assertViewHas('coldspotTop5', fn (array $rows): bool => array_column($rows, 'grid') === ['G-4']);
    }

    public function test_admin_mengubah_grid_dan_cakupan_titik(): void
    {
        $p6 = $this->point('P6');

        $this->actingAs(User::factory()->admin()->create())->put(route('admin.titik-pengamatan.update', $p6), [
            'nama' => 'Regulating Pond 2',
            'grid' => 'c16',
            'cakupan_grid' => 'C-15, c-17; B-16',
            'fokus' => 'Kolam retensi utara',
            'aktif' => '1',
            'terkonfirmasi' => '1',
        ])->assertRedirect(route('admin.verifikasi.master-titik'));

        $p6->refresh();
        $this->assertSame('C-16', $p6->grid);
        $this->assertSame(['C-16', 'C-15', 'C-17', 'B-16'], $p6->cakupan_grid);
        $this->assertTrue($p6->terkonfirmasi);
    }

    public function test_admin_tidak_bisa_menyimpan_grid_di_luar_gridmap(): void
    {
        $p6 = $this->point('P6');

        $this->actingAs(User::factory()->admin()->create())->put(route('admin.titik-pengamatan.update', $p6), [
            'nama' => 'Regulating Pond 2',
            'grid' => 'M-30',
            'cakupan_grid' => 'C-17, X-1',
        ])->assertSessionHasErrors([
            'grid' => 'Kode grid "M-30" tidak ada di gridmap (A–L × 1–29).',
            'cakupan_grid.1' => 'Kode grid "X-1" tidak ada di gridmap (A–L × 1–29).',
        ]);

        $this->assertSame('C-17', $p6->refresh()->grid);
    }

    public function test_pegawai_tidak_bisa_mengubah_titik(): void
    {
        $p6 = $this->point('P6');

        $this->actingAs(User::factory()->create(['role' => 'pegawai']))
            ->put(route('admin.titik-pengamatan.update', $p6), ['nama' => 'Diubah', 'grid' => 'A-1', 'cakupan_grid' => 'A-1'])
            ->assertRedirect(route('user.dashboard'));

        $this->assertSame('C-17', $p6->refresh()->grid);
    }

    private function point(string $code): TitikPengamatan
    {
        return TitikPengamatan::where('kode', $code)->sole();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function scoresForTestDate(): array
    {
        $date = CarbonImmutable::parse(self::TANGGAL);

        return app(GridRiskService::class)->scores($date, $date);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function laporanPayload(string $grid, array $overrides = []): array
    {
        return array_merge([
            'tanggal' => '2026-11-20',
            'jam' => '06:15',
            'nama_petugas' => 'Petugas AMC Lapangan',
            'unit_kerja' => 'Apron Movement Control (AMC)',
            'area_inspeksi' => 'Runway',
            'grid_lokasi' => $grid,
            'kondisi_cuaca' => 'Cerah',
            'tanda_tangan' => 'data:image/png;base64,sample_signature_data_for_test_1234567890',
            'satwa' => [['nama' => 'Burung Kuntul', 'lokasi' => [['grid' => $grid, 'jumlah' => 6]]]],
            'kondisi_apron' => 'Kering',
            'tindak_lanjut' => 'Telah ditangani',
            'detail_pengusiran' => 'Sirene patroli',
        ], $overrides);
    }

    private function createObservation(string $grid, string $species, int $count, string $tanggal = self::TANGGAL): void
    {
        $laporan = Laporan::create([
            'user_id' => User::factory()->create()->id,
            'tanggal' => $tanggal,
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
            'nama_satwa' => $species,
            'jumlah' => $count,
            'grid' => $grid,
        ]);
    }
}
