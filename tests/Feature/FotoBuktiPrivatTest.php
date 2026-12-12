<?php

namespace Tests\Feature;

use App\Models\FotoLaporan;
use App\Models\JenisSatwa;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Foto bukti tersimpan di disk privat dan hanya bisa dibuka pemilik laporan atau admin.
 */
class FotoBuktiPrivatTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $foto = $this->fotoMilik(User::factory()->create(['role' => 'pegawai']));

        $this->get($foto->url)->assertRedirect(route('login'));
    }

    #[TestWith(['satwa'])]
    #[TestWith(['extra'])]
    public function test_pemilik_laporan_dapat_membuka_foto_tanpa_cache_bersama(string $tipe): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai']);
        $foto = $this->fotoMilik($pegawai, $tipe);

        $response = $this->actingAs($pegawai)->get($foto->url);

        $response->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame('isi-foto', $response->streamedContent());
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
    }

    public function test_admin_dapat_membuka_foto_semua_laporan(): void
    {
        $foto = $this->fotoMilik(User::factory()->create(['role' => 'pegawai']));

        $this->actingAs(User::factory()->admin()->create())->get($foto->url)->assertOk();
    }

    public function test_pegawai_lain_mendapat_404(): void
    {
        $foto = $this->fotoMilik(User::factory()->create(['role' => 'pegawai']));

        $this->actingAs(User::factory()->create(['role' => 'pegawai']))->get($foto->url)->assertNotFound();
    }

    public function test_berkas_tanpa_data_laporan_mendapat_404(): void
    {
        Storage::disk('local')->put('uploads/satwa/tanpa_data.jpg', 'isi-foto');

        $this->actingAs(User::factory()->admin()->create())
            ->get('/storage/uploads/satwa/tanpa_data.jpg')
            ->assertNotFound();
    }

    public function test_perintah_memindahkan_foto_lama_kecuali_foto_katalog(): void
    {
        Storage::disk('public')->put('uploads/satwa/lama.jpg', 'foto-lama');
        Storage::disk('public')->put('uploads/extra/lama.png', 'extra-lama');
        Storage::disk('public')->put('uploads/satwa/katalog.jpg', 'katalog');
        JenisSatwa::create(['nama' => 'Satwa Uji', 'foto_path' => 'uploads/satwa/katalog.jpg']);

        $this->artisan('foto:pindah-privat')->assertSuccessful();
        $this->artisan('foto:pindah-privat')->assertSuccessful();

        $this->assertSame(['uploads/satwa/katalog.jpg'], Storage::disk('public')->allFiles());
        $this->assertSame('foto-lama', Storage::disk('local')->get('uploads/satwa/lama.jpg'));
        $this->assertSame('extra-lama', Storage::disk('local')->get('uploads/extra/lama.png'));
    }

    public function test_perintah_tidak_menimpa_atau_menghapus_bila_isi_berbeda(): void
    {
        Storage::disk('public')->put('uploads/satwa/sama.jpg', 'versi-publik');
        Storage::disk('local')->put('uploads/satwa/sama.jpg', 'versi-privat');

        $this->artisan('foto:pindah-privat')->assertFailed();

        $this->assertSame('versi-publik', Storage::disk('public')->get('uploads/satwa/sama.jpg'));
        $this->assertSame('versi-privat', Storage::disk('local')->get('uploads/satwa/sama.jpg'));
    }

    private function fotoMilik(User $pegawai, string $tipe = 'satwa'): FotoLaporan
    {
        $laporan = Laporan::create([
            'user_id' => $pegawai->id,
            'nama_petugas' => 'Petugas Uji',
            'tanggal' => '2026-12-12',
            'jam' => '06:15',
            'kondisi_cuaca' => 'Cerah',
            'unit_kerja' => 'AMC',
            'area_inspeksi' => 'Runway',
            'grid_lokasi' => 'K-10',
            'status' => 'belum',
        ]);
        $namaFile = 'uji_'.uniqid().'.jpg';
        Storage::disk('local')->put("uploads/{$tipe}/{$namaFile}", 'isi-foto');

        return FotoLaporan::create([
            'laporan_id' => $laporan->id,
            'nama_file' => $namaFile,
            'tipe' => $tipe,
            'foto_path' => "uploads/{$tipe}/{$namaFile}",
        ]);
    }
}
