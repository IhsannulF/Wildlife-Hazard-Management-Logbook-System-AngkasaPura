<?php

namespace Tests\Feature;

use App\Models\JenisSatwa;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * PRD v2.2 FR-W0.3: katalog satwa tanpa jenis ganda, kategori kosong, dan foto dari URL luar.
 */
class RapikanKatalogSatwaTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        JenisSatwa::query()->delete();
    }

    public function test_jenis_ganda_digabung_dan_detail_kosong_dilengkapi(): void
    {
        $kept = JenisSatwa::create(['nama' => 'Burung Kuntul Kerbau', 'tingkat_risiko' => 'sedang', 'foto_path' => 'kuntul_kerbau.jpeg']);
        JenisSatwa::create(['nama' => 'Kuntul Kerbau', 'kategori' => 'burung', 'tingkat_risiko' => 'kritis', 'jam_puncak' => '07:00 - 10:00 WIB', 'foto_path' => 'https://example.com/foto.jpg']);

        $this->runMigration();

        $this->assertSame(['Burung Kuntul Kerbau'], JenisSatwa::pluck('nama')->all());
        $kept->refresh();
        $this->assertSame('07:00 - 10:00 WIB', $kept->jam_puncak);
        $this->assertSame('sedang', $kept->tingkat_risiko);
        $this->assertSame('kuntul_kerbau.jpeg', $kept->foto_path);
    }

    public function test_jenis_tanpa_pasangan_tidak_dihapus(): void
    {
        JenisSatwa::create(['nama' => 'Biawak Air', 'kategori' => 'reptil']);

        $this->runMigration();

        $this->assertDatabaseHas('jenis_satwa', ['nama' => 'Biawak Air']);
    }

    public function test_kategori_kosong_diisi_hanya_untuk_burung(): void
    {
        $burung = JenisSatwa::create(['nama' => 'Burung Cangak Abu']);
        $lain = JenisSatwa::create(['nama' => 'Satwa Uji']);

        $this->runMigration();

        $this->assertSame('burung', $burung->fresh()->kategori);
        $this->assertNull($lain->fresh()->kategori);
    }

    public function test_foto_url_luar_diganti_file_lokal_tanpa_menimpa_foto_unggahan(): void
    {
        $external = JenisSatwa::create(['nama' => 'Burung Elang Tikus', 'foto_path' => 'https://example.com/elang.jpg']);
        $uploaded = JenisSatwa::create(['nama' => 'Anjing Liar', 'foto_path' => 'satwa_unggahan.jpg']);

        $this->runMigration();

        $this->assertSame('elang_tikus.jpeg', $external->fresh()->foto_path);
        $this->assertFileExists(public_path('images/elang_tikus.jpeg'));
        $this->assertSame('satwa_unggahan.jpg', $uploaded->fresh()->foto_path);
    }

    private function runMigration(): void
    {
        (require database_path('migrations/2026_12_13_023933_rapikan_katalog_jenis_satwa.php'))->up();
    }
}
