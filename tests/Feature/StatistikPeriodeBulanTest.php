<?php

namespace Tests\Feature;

use App\Models\DetailSatwa;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Peta grid statistik dapat difilter per rentang bulan pilihan pengguna (1 bulan, 2 bulan, dst.).
 */
class StatistikPeriodeBulanTest extends TestCase
{
    use DatabaseTransactions;

    public function test_rentang_satu_bulan_hanya_menampilkan_temuan_bulan_itu(): void
    {
        $this->createObservation('2019-03-10', 'G-10', 6);
        $this->createObservation('2019-05-10', 'A-20', 4);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.statistik', [
            'time_filter' => 'custom',
            'dari' => '2019-03',
            'sampai' => '2019-03',
        ]));

        $response->assertOk();
        $response->assertViewHas('periodeLabel', 'Mar 2019 (1 bulan)');
        $response->assertViewHas('gridAgg', fn (array $grids): bool => isset($grids['G-10']) && ! isset($grids['A-20']));
        $response->assertViewHas('heatmapZonasi', fn (array $heatmap): bool => $heatmap['G-10']['indeks'] > 0 && $heatmap['A-20']['indeks'] === 0.0);
    }

    public function test_rentang_beberapa_bulan_dan_urutan_terbalik_ditukar(): void
    {
        $this->createObservation('2019-03-10', 'G-10', 6);
        $this->createObservation('2019-05-10', 'A-20', 4);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.statistik', [
            'time_filter' => 'custom',
            'dari' => '2019-05',
            'sampai' => '2019-03',
        ]));

        $response->assertViewHas('periodeLabel', 'Mar 2019 – Mei 2019 (3 bulan)');
        $response->assertViewHas('gridAgg', fn (array $grids): bool => isset($grids['G-10'], $grids['A-20']));
    }

    public function test_kartu_ringkasan_mengikuti_data_periode(): void
    {
        $this->createObservation('2019-03-10', 'G-10', 6);
        $admin = User::factory()->admin()->create();
        $period = fn (string $month): array => ['time_filter' => 'custom', 'dari' => $month, 'sampai' => $month];

        $this->actingAs($admin)->get(route('admin.statistik', $period('2019-03')))
            ->assertSee('1 Grid Belum Ditangani')
            ->assertSee('Perlu Penanganan')
            ->assertViewHas('efektivitasDispersal', 0.0);
        $this->get(route('admin.statistik', $period('2019-04')))
            ->assertSee('0 Grid Belum Ditangani')
            ->assertSee('Tidak Ada Tunggakan')
            ->assertViewHas('efektivitasDispersal', null);
    }

    public function test_filter_kategori_tetap_membawa_periode_pilihan(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.statistik', [
            'time_filter' => 'custom',
            'dari' => '2019-03',
            'sampai' => '2019-04',
        ]));

        $response->assertSee(route('admin.statistik', ['time_filter' => 'custom', 'dari' => '2019-03', 'sampai' => '2019-04', 'kategori' => 'burung', 'zona' => 'all']));
    }

    public function test_baris_grid_menuju_berita_acara_grid_itu_pada_periode_yang_sama(): void
    {
        $this->createObservation('2019-03-10', 'G-10', 6);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.statistik', [
            'time_filter' => 'custom',
            'dari' => '2019-03',
            'sampai' => '2019-03',
        ]));

        $response->assertSee(route('admin.verifikasi', ['search' => 'G-10', 'start_date' => '2019-03-01', 'end_date' => '2019-03-31']));
        $response->assertSee('1 Temuan');
    }

    public function test_format_bulan_tidak_valid_ditolak(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.statistik', [
            'time_filter' => 'custom',
            'dari' => '03-2019',
        ]));

        $response->assertSessionHasErrors('dari');
    }

    private function createObservation(string $date, string $grid, int $count): void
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

        DetailSatwa::create(['laporan_id' => $laporan->id, 'nama_satwa' => 'Burung Kuntul Kerbau', 'jumlah' => $count, 'grid' => $grid]);
    }
}
