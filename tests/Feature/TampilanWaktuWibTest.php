<?php

namespace Tests\Feature;

use App\Models\DetailSatwa;
use App\Models\Laporan;
use App\Models\PrediksiBirdstrikeAi;
use App\Models\Tanggapan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * PRD v2.2 FR-W0.1–W0.2: jam yang tampil adalah jam pengamatan WIB, bukan waktu input UTC.
 */
class TampilanWaktuWibTest extends TestCase
{
    use DatabaseTransactions;

    private const SATWA = 'Satwa Uji Waktu WIB';

    /**
     * @return array<string, array{string}>
     */
    public static function adminTableProvider(): array
    {
        return [
            'verifikasi' => ['/admin/verifikasi'],
            'log patroli' => ['/admin/verifikasi/patroli'],
            'backup temuan' => ['/admin/verifikasi/backup-temuan'],
        ];
    }

    #[DataProvider('adminTableProvider')]
    public function test_tabel_admin_menampilkan_jam_pengamatan(string $url): void
    {
        $this->createLaporan('06:17:00');

        $response = $this->actingAs(User::factory()->admin()->create())->get($url.'?search='.urlencode(self::SATWA));

        $response->assertOk()->assertSee(self::SATWA)->assertSee('06:17')->assertDontSee('23:41');
    }

    #[DataProvider('adminTableProvider')]
    public function test_laporan_tanpa_jam_memakai_waktu_input_dalam_wib(string $url): void
    {
        $this->createLaporan(null);

        $response = $this->actingAs(User::factory()->admin()->create())->get($url.'?search='.urlencode(self::SATWA));

        $response->assertOk()->assertSee(self::SATWA)->assertSee('06:41')->assertDontSee('23:41');
    }

    public function test_riwayat_petugas_memakai_waktu_input_dalam_wib(): void
    {
        $laporan = $this->createLaporan(null);

        $response = $this->actingAs($laporan->user)->get(route('user.berita-acara'));

        $response->assertOk()->assertSee('06:41 WIB')->assertDontSee('23:41 WIB');
    }

    public function test_log_patroli_tidak_menampilkan_kolom_call_atc(): void
    {
        $this->createLaporan('06:17:00');

        $response = $this->actingAs(User::factory()->admin()->create())->get('/admin/verifikasi/patroli');

        $response->assertOk()->assertSee('ID Patroli')->assertDontSee('Call ATC');
    }

    public function test_waktu_cetak_dan_terbit_berita_acara_dalam_wib(): void
    {
        $laporan = $this->createLaporan('06:17:00');
        $this->travelTo('2019-03-12 20:05:00');

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.laporan.cetak', $laporan->id));

        $response->assertOk()->assertSee('11/03/2019 06:41 WIB')->assertSee('13/03/2019 03:05 WIB');
    }

    public function test_waktu_tanggapan_dalam_wib(): void
    {
        $laporan = $this->createLaporan('06:17:00');
        $tanggapan = new Tanggapan(['laporan_id' => $laporan->id, 'user_id' => $laporan->user_id, 'kategori_tanggapan' => 'instruksi', 'isi' => 'Uji']);
        $tanggapan->forceFill(['created_at' => '2019-03-10 23:41:00'])->save();

        $this->actingAs(User::factory()->admin()->create())
            ->getJson(route('admin.laporan.detail', $laporan->id))
            ->assertJsonPath('tanggapan.0.created_at_human', '11 Mar 2019, 06:41 WIB');
        $this->actingAs($laporan->user)
            ->getJson(route('laporan.detail.user', $laporan->id))
            ->assertSee('11 Mar 2019, 06:41 WIB');
    }

    public function test_riwayat_prediksi_ai_menampilkan_waktu_analisis_wib(): void
    {
        $this->travelTo('2035-03-10 23:41:00');
        PrediksiBirdstrikeAi::factory()->create();

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.ai.prediksi.index'));

        $response->assertOk()->assertSee('06:41 WIB')->assertDontSee('23:41 WIB');
    }

    /**
     * Waktu input 23:41 UTC = 06:41 WIB keesokan harinya.
     */
    private function createLaporan(?string $jam): Laporan
    {
        $laporan = Laporan::create([
            'user_id' => User::factory()->create()->id,
            'nama_petugas' => 'Petugas Uji',
            'tanggal' => '2019-03-11',
            'jam' => $jam,
            'kondisi_cuaca' => 'Cerah',
            'unit_kerja' => 'Apron Movement Control (AMC)',
            'area_inspeksi' => 'Runway',
            'grid_lokasi' => 'G-10',
            'status' => 'belum',
        ]);
        $laporan->forceFill(['created_at' => '2019-03-10 23:41:00'])->save();

        $detail = DetailSatwa::create(['laporan_id' => $laporan->id, 'nama_satwa' => self::SATWA, 'jumlah' => 2, 'grid' => 'G-10']);
        $detail->forceFill(['created_at' => '2019-03-10 23:41:00'])->save();

        return $laporan;
    }
}
