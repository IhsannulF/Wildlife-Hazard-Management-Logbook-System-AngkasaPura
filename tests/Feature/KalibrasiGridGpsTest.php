<?php

namespace Tests\Feature;

use App\Models\GridCell;
use App\Models\User;
use App\Support\AirportGridGeometry;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * FR-0.8: koordinat GPS ke kode grid pada gridmap yang diputar mengikuti arah runway.
 */
class KalibrasiGridGpsTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Koordinat landmark dari OpenStreetMap, grid dibaca dari gambar gridmap; tidak dipakai saat kalibrasi.
     *
     * @return array<string, array{float, float, string|null}>
     */
    public static function landmarks(): array
    {
        return [
            'taxiway N1 dekat threshold RWY 10' => [-7.376933, 112.774138, 'G-8'],
            'taxiway N3N' => [-7.377279, 112.788945, 'F-16'],
            'taxiway N7 dekat threshold RWY 28' => [-7.381067, 112.800047, 'G-22'],
            'Terminal 1' => [-7.374999, 112.795299, 'D-19'],
            'Terminal 2' => [-7.383235, 112.776686, 'J-10'],
            'pusat kota Surabaya' => [-7.2575, 112.7521, null],
        ];
    }

    #[DataProvider('landmarks')]
    public function test_gps_landmark_jatuh_di_grid_yang_sesuai_gridmap(float $lat, float $lng, ?string $grid): void
    {
        $this->assertSame($grid, AirportGridGeometry::gridFromGps($lat, $lng));
    }

    public function test_atribut_sel_tersimpan_memakai_runway_terkalibrasi(): void
    {
        $cells = GridCell::whereIn('grid', ['G-5', 'G-8', 'G-22', 'G-25'])->get()->keyBy('grid');

        $this->assertTrue($cells['G-5']->di_approach);
        $this->assertSame('runway', $cells['G-8']->zona);
        $this->assertSame('runway', $cells['G-22']->zona);
        $this->assertTrue($cells['G-25']->di_approach);
        $this->assertSame('28', $cells['G-25']->runway_terdekat);
    }

    public function test_form_inspeksi_menyediakan_pilihan_grid_dari_gps(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pegawai']))
            ->get(route('laporan.create'))
            ->assertOk()
            ->assertSee('id="btnLokasiSaya"', false)
            ->assertSee('const GPS_TRANSFORM = {"kolom":[', false);
    }
}
