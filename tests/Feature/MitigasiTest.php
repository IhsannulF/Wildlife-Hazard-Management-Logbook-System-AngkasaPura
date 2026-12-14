<?php

namespace Tests\Feature;

use App\Models\DetailSatwa;
use App\Models\Laporan;
use App\Models\Mitigasi;
use App\Models\TitikPengamatan;
use App\Models\User;
use App\Services\Risk\MitigationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Menu mitigasi (PRD v2.1 F7). Data uji memakai tahun 2031 agar terpisah dari data pengembangan.
 */
class MitigasiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->travelTo('2031-04-01 09:00:00');
    }

    public function test_tamu_dan_pegawai_tidak_bisa_mencatat_mitigasi(): void
    {
        $jumlah = Mitigasi::count();

        $this->post(route('admin.mitigasi.store'), $this->isian())->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'pegawai']))
            ->post(route('admin.mitigasi.store'), $this->isian())
            ->assertRedirect(route('user.dashboard'));

        $this->assertSame($jumlah, Mitigasi::count());
    }

    public function test_admin_mencatat_mitigasi_grid_dengan_tautan_berita_acara(): void
    {
        $admin = User::factory()->admin()->create();
        $laporan = $this->pengamatan('2031-03-01', 'K-10', 2)->laporan;

        $this->actingAs($admin)
            ->post(route('admin.mitigasi.store'), $this->isian(['grid' => 'k10', 'no_laporan' => $laporan->no_laporan]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.mitigasi.index'));

        $mitigasi = Mitigasi::where('dicatat_oleh', $admin->id)->sole();
        $this->assertSame(['K-10'], $mitigasi->cakupan_grid);
        $this->assertSame($laporan->id, $mitigasi->laporan_id);
        $this->assertSame('2031-03-10', $mitigasi->tanggal->toDateString());
    }

    public function test_cakupan_titik_disalin_dan_tidak_ikut_berubah(): void
    {
        $admin = User::factory()->admin()->create();
        $titik = TitikPengamatan::factory()->create(['cakupan_grid' => ['C-3', 'C-4']]);
        $isian = $this->isian(['grid' => '', 'titik_pengamatan_id' => $titik->id]);

        $this->actingAs($admin)->post(route('admin.mitigasi.store'), $isian)->assertSessionHasNoErrors();
        $titik->update(['cakupan_grid' => ['D-5']]);
        $mitigasi = Mitigasi::where('dicatat_oleh', $admin->id)->sole();
        $this->actingAs($admin)->put(route('admin.mitigasi.update', $mitigasi), $isian)->assertSessionHasNoErrors();

        $this->assertSame(['C-3', 'C-4'], $mitigasi->fresh()->cakupan_grid);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function isianTidakValid(): array
    {
        return [
            'tanggal masa depan' => [['tanggal' => '2031-04-02'], 'tanggal'],
            'tanpa grid dan titik' => [['grid' => ''], 'grid'],
            'grid di luar gridmap' => [['grid' => 'Z-40'], 'grid'],
            'jenis di luar daftar' => [['jenis' => 'sihir'], 'jenis'],
            'hasil di luar daftar' => [['hasil' => 'mungkin'], 'hasil'],
            'pelaksana kosong' => [['petugas' => ''], 'petugas'],
            'berita acara tidak ada' => [['no_laporan' => 'BA-TIDAK-ADA'], 'no_laporan'],
        ];
    }

    /**
     * @param  array<string, mixed>  $perubahan
     */
    #[DataProvider('isianTidakValid')]
    public function test_isian_tidak_valid_ditolak(array $perubahan, string $kolom): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.mitigasi.store'), $this->isian($perubahan))
            ->assertSessionHasErrors($kolom);

        $this->assertDatabaseMissing('mitigasi', ['dicatat_oleh' => $admin->id]);
    }

    public function test_titik_dan_grid_tidak_boleh_diisi_bersamaan(): void
    {
        $titik = TitikPengamatan::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.mitigasi.store'), $this->isian(['titik_pengamatan_id' => $titik->id]))
            ->assertSessionHasErrors('titik_pengamatan_id');
    }

    public function test_foto_disimpan_privat_diganti_dan_dihapus_bersama_catatan(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->post(route('admin.mitigasi.store'), $this->isian(['foto_sebelum' => UploadedFile::fake()->image('a.jpg')]))
            ->assertSessionHasNoErrors();
        $mitigasi = Mitigasi::where('dicatat_oleh', $admin->id)->sole();
        $lama = $mitigasi->foto_sebelum;
        Storage::disk('local')->assertExists($lama);
        $this->assertStringStartsWith('uploads/mitigasi/foto_sebelum_', $lama);

        $respons = $this->actingAs($admin)->get(route('admin.mitigasi.foto', [$mitigasi, 'sebelum']))->assertOk();
        $this->assertStringContainsString('no-store', $respons->headers->get('Cache-Control'));
        $this->actingAs($admin)->get(route('admin.mitigasi.foto', [$mitigasi, 'sesudah']))->assertNotFound();

        $this->actingAs($admin)
            ->put(route('admin.mitigasi.update', $mitigasi), $this->isian(['foto_sebelum' => UploadedFile::fake()->image('b.png')]))
            ->assertSessionHasNoErrors();
        $baru = $mitigasi->fresh()->foto_sebelum;
        Storage::disk('local')->assertMissing($lama);
        Storage::disk('local')->assertExists($baru);

        $this->actingAs($admin)->delete(route('admin.mitigasi.destroy', $mitigasi))->assertRedirect();
        Storage::disk('local')->assertMissing($baru);
        $this->assertModelMissing($mitigasi);
    }

    public function test_pegawai_tidak_bisa_membuka_foto_mitigasi(): void
    {
        $mitigasi = Mitigasi::factory()->create(['foto_sebelum' => 'uploads/mitigasi/uji.jpg']);
        Storage::disk('local')->put('uploads/mitigasi/uji.jpg', 'isi');

        $this->actingAs(User::factory()->create(['role' => 'pegawai']))
            ->get(route('admin.mitigasi.foto', [$mitigasi, 'sebelum']))
            ->assertRedirect(route('user.dashboard'));
    }

    public function test_berkas_bukan_gambar_ditolak(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.mitigasi.store'), $this->isian([
                'foto_sebelum' => UploadedFile::fake()->createWithContent('foto.php', '<?php echo "uji unggah"; ?>'),
            ]))
            ->assertSessionHasErrors('foto_sebelum');

        $this->assertDatabaseMissing('mitigasi', ['dicatat_oleh' => $admin->id]);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_status_grid_mengikuti_mitigasi_selesai_dan_temuan_sesudahnya(): void
    {
        foreach (['A-1', 'A-2', 'A-3'] as $grid) {
            $this->pengamatan('2031-03-10', $grid, 3);
        }
        $this->pengamatan('2031-03-20', 'A-2', 1);
        Mitigasi::factory()->create(['cakupan_grid' => ['A-1', 'A-2']]);
        Mitigasi::factory()->create(['cakupan_grid' => ['A-3'], 'hasil' => 'sebagian']);

        $status = app(MitigationService::class)->gridStatuses(['A-1', 'A-2', 'A-3']);

        $this->assertSame(['A-1' => 'ditangani', 'A-2' => 'muncul_lagi', 'A-3' => 'belum'], $status);
    }

    public function test_efektivitas_membandingkan_tujuh_hari_tanpa_hari_pelaksanaan(): void
    {
        // Di luar jendela (8 hari), hari pelaksanaan, dan grid lain tidak boleh ikut dihitung.
        $this->pengamatan('2031-03-02', 'B-2', 99);
        $this->pengamatan('2031-03-03', 'B-2', 6);
        $this->pengamatan('2031-03-09', 'B-2', 4);
        $this->pengamatan('2031-03-10', 'B-2', 50);
        $this->pengamatan('2031-03-11', 'B-3', 50);
        $this->pengamatan('2031-03-17', 'B-2', 5);
        $this->pengamatan('2031-03-18', 'B-2', 99);
        $mitigasi = Mitigasi::factory()->create(['cakupan_grid' => ['B-2']]);

        $hasil = app(MitigationService::class)->effectiveness(Mitigasi::whereKey($mitigasi->id)->get())[$mitigasi->id];

        $this->assertSame(
            ['status' => 'terukur', 'sebelum_ekor' => 10, 'sebelum_pengamatan' => 2, 'sesudah_ekor' => 5, 'sesudah_pengamatan' => 1, 'perubahan_persen' => -50],
            $hasil
        );
    }

    public function test_efektivitas_belum_dinilai_bila_waktu_atau_data_kurang(): void
    {
        $this->pengamatan('2031-03-09', 'B-4', 4);
        $lama = Mitigasi::factory()->create(['cakupan_grid' => ['B-4']]);
        $baru = Mitigasi::factory()->create(['cakupan_grid' => ['B-4'], 'tanggal' => '2031-03-25']);

        $hasil = app(MitigationService::class)->effectiveness(Mitigasi::whereKey([$lama->id, $baru->id])->get());

        $this->assertSame('data_kurang', $hasil[$lama->id]['status']);
        $this->assertNull($hasil[$lama->id]['perubahan_persen']);
        $this->assertSame('menunggu', $hasil[$baru->id]['status']);
    }

    public function test_daftar_dapat_disaring_menurut_grid(): void
    {
        Mitigasi::factory()->create(['cakupan_grid' => ['E-1', 'E-2'], 'petugas' => 'Regu Cakupan E']);
        Mitigasi::factory()->create(['cakupan_grid' => ['F-1'], 'petugas' => 'Regu Grid F']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.mitigasi.index', ['grid' => 'e2']))
            ->assertOk()
            ->assertSee('Regu Cakupan E')
            ->assertDontSee('Regu Grid F');
    }

    public function test_halaman_statistik_menampilkan_status_hotspot_dan_riwayat_grid(): void
    {
        $this->pengamatan('2031-03-09', 'G-7', 30);
        Mitigasi::factory()->create(['cakupan_grid' => ['G-7'], 'petugas' => '<b>Regu G</b>']);

        $respons = $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.statistik', ['time_filter' => 'custom', 'dari' => '2031-03', 'sampai' => '2031-03']))
            ->assertOk()
            ->assertSee('data-status-mitigasi="ditangani"', false)
            ->assertDontSee('<b>Regu G</b>', false);

        $this->assertSame('ditangani', $respons->viewData('mitigasiPerGrid')['G-7']['status']);
    }

    /**
     * @param  array<string, mixed>  $perubahan
     * @return array<string, mixed>
     */
    private function isian(array $perubahan = []): array
    {
        return [
            'tanggal' => '2031-03-10',
            'grid' => 'K-10',
            'jenis' => 'habitat',
            'petugas' => 'Regu Lapangan',
            'hasil' => 'selesai',
            ...$perubahan,
        ];
    }

    private function pengamatan(string $tanggal, string $grid, int $jumlah): DetailSatwa
    {
        $laporan = Laporan::create([
            'user_id' => User::factory()->create()->id,
            'nama_petugas' => 'Petugas Uji',
            'tanggal' => $tanggal,
            'jam' => '06:15',
            'kondisi_cuaca' => 'Cerah',
            'unit_kerja' => 'AMC',
            'area_inspeksi' => 'Runway',
            'grid_lokasi' => $grid,
            'status' => 'belum',
        ]);

        return DetailSatwa::create([
            'laporan_id' => $laporan->id,
            'nama_satwa' => 'Burung Kuntul',
            'jumlah' => $jumlah,
            'grid' => $grid,
        ]);
    }
}
