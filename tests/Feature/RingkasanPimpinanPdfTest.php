<?php

namespace Tests\Feature;

use App\Models\Attractor;
use App\Models\DetailSatwa;
use App\Models\HistoriBirdstrike;
use App\Models\Laporan;
use App\Models\Mitigasi;
use App\Models\User;
use App\Services\RingkasanPimpinanPdfService;
use App\Support\StatistikPeriode;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * PDF ringkasan untuk pimpinan (PRD v2.1 F6): angkanya sama dengan dashboard dan halaman Statistik.
 */
class RingkasanPimpinanPdfTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_mengunduh_pdf_sesuai_periode(): void
    {
        $this->createObservation('2019-03-10', 'G-10', 'Burung Kuntul Kerbau', 6);

        $response = $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.statistik.ringkasan-pdf', ['time_filter' => 'custom', 'dari' => '2019-03', 'sampai' => '2019-04']));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertDownload('Ringkasan_WHMS_mar_2019_apr_2019.pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_periode_tanpa_data_tetap_menghasilkan_pdf(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.statistik.ringkasan-pdf', ['time_filter' => 'year', 'tahun' => 2018]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_pegawai_dan_tamu_tidak_bisa_mengunduh(): void
    {
        $this->get(route('admin.statistik.ringkasan-pdf'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => 'pegawai']))
            ->get(route('admin.statistik.ringkasan-pdf'))
            ->assertRedirect(route('user.dashboard'));
    }

    public function test_periode_tidak_valid_ditolak(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.statistik.ringkasan-pdf', ['time_filter' => 'custom', 'dari' => 'maret', 'tahun' => 99999]))
            ->assertSessionHasErrors(['dari', 'tahun']);
    }

    public function test_angka_sama_dengan_dashboard_dan_halaman_statistik(): void
    {
        $this->createObservation('2019-03-10', 'G-10', 'Burung Kuntul Kerbau', 6);
        $this->createObservation('2019-03-31', 'F-9', 'Burung Pecuk Padi', 9);
        $this->createObservation('2019-12-31', 'A-20', 'Burung Kuntul Kerbau', 4);
        $this->createObservation('2019-05-02', 'G-10', 'Biawak Air', 3);
        HistoriBirdstrike::factory()->create(['tanggal_kejadian' => '2019-12-31', 'jenis_kejadian' => 'strike']);
        HistoriBirdstrike::factory()->create(['tanggal_kejadian' => '2019-01-01', 'jenis_kejadian' => 'near_miss']);
        $this->actingAs(User::factory()->admin()->create());

        $summary = $this->payload('year', 2019);
        $dashboard = $this->get(route('admin.dashboard', ['tahun' => 2019]))->viewData('statistik');
        $statistik = $this->get(route('admin.statistik', ['time_filter' => 'year', 'tahun' => 2019]));

        $this->assertSame(
            [4, 19, 2, 2],
            [$summary['burung']['observasi'], $summary['burung']['burung'], $summary['burung']['jenis'], $summary['kejadian']['total']]
        );
        $this->assertSame(array_intersect_key($dashboard['kpi'], array_flip(['observasi', 'burung', 'jenis'])), array_intersect_key($summary['burung'], array_flip(['observasi', 'burung', 'jenis'])));
        $this->assertSame($dashboard['kpi']['kejadian'], $summary['kejadian']['total']);
        $this->assertSame([1, 1], [$summary['kejadian']['strike'], $summary['kejadian']['near_miss']]);
        $this->assertSame($dashboard['top_jenis'], $summary['burung']['top_jenis']);
        $this->assertSame($dashboard['tren']['burung'], array_column($summary['burung']['tren'], 'burung'));
        $this->assertSame($dashboard['tren']['observasi'], array_column($summary['burung']['tren'], 'observasi'));
        $this->assertSame(
            array_column($statistik->viewData('hotspotTop10'), 'skor', 'grid'),
            array_column($summary['hotspot'], 'skor', 'grid')
        );
    }

    public function test_hotspot_memuat_status_mitigasi_dan_attractor_pada_periode(): void
    {
        $this->createObservation('2019-03-10', 'G-10', 'Burung Kuntul Kerbau', 6);
        $this->createObservation('2019-03-10', 'A-25', 'Burung Kuntul Kerbau', 6);
        Mitigasi::factory()->create(['tanggal' => '2019-03-20', 'cakupan_grid' => ['G-10']]);
        Mitigasi::factory()->create(['tanggal' => '2019-04-01', 'cakupan_grid' => ['A-25'], 'hasil' => 'sebagian']);
        Attractor::factory()->aktif('2019-01-01')->create(['nama' => '<b>Kolam</b> Uji', 'cakupan_grid' => ['F-11']]);
        Attractor::factory()->aktif('2019-04-01')->create(['nama' => 'Sawah Baru', 'cakupan_grid' => ['A-25']]);

        $summary = $this->payload('custom', 2019, '2019-03');
        $hotspots = array_column($summary['hotspot'], null, 'grid');

        $this->assertSame(['Ditangani', true], [$hotspots['G-10']['status_label'], $hotspots['G-10']['dekat_attractor']]);
        $this->assertSame(['Belum ditangani', false], [$hotspots['A-25']['status_label'], $hotspots['A-25']['dekat_attractor']]);
        $this->assertSame(1, $summary['mitigasi']);
        $this->assertSame(['<b>Kolam</b> Uji'], array_column($summary['attractor'], 'nama'));

        $this->view('reports.ringkasan-pimpinan-pdf', ['ringkasan' => $summary])
            ->assertSee('<b>Kolam</b> Uji')
            ->assertDontSee('<b>Kolam</b>', false);
    }

    public function test_rentang_lebih_dari_dua_tahun_diringkas_per_tahun(): void
    {
        $this->createObservation('2016-03-10', 'G-10', 'Burung Kuntul Kerbau', 6);
        $this->createObservation('2019-03-10', 'G-10', 'Burung Kuntul Kerbau', 5);

        $trend = $this->payload('custom', 2019, '2016-02', '2019-03')['burung'];

        $this->assertSame('tahun', $trend['satuan_tren']);
        $this->assertSame(['2016' => 6, '2017' => 0, '2018' => 0, '2019' => 5], array_column($trend['tren'], 'burung', 'label'));
    }

    public function test_bulan_yang_belum_berjalan_tidak_ditampilkan(): void
    {
        $this->travelTo('2019-03-15 09:00:00');

        $this->assertSame(
            ['Jan 2019', 'Feb 2019', 'Mar 2019'],
            array_column($this->payload('year', 2019)['burung']['tren'], 'label')
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $timeFilter, int $tahun, ?string $dari = null, ?string $sampai = null): array
    {
        return app(RingkasanPimpinanPdfService::class)->payload(StatistikPeriode::make($timeFilter, $tahun, $dari, $sampai));
    }

    private function createObservation(string $date, string $grid, string $species, int $count): void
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

        DetailSatwa::create(['laporan_id' => $laporan->id, 'nama_satwa' => $species, 'jumlah' => $count, 'grid' => $grid]);
    }
}
