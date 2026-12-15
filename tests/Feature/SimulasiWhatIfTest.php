<?php

namespace Tests\Feature;

use App\Models\JenisSatwa;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Silabus SIE: simulasi What-If skor matriks WHMP dari ukuran tubuh, kawanan, dan penundaan potong rumput.
 */
class SimulasiWhatIfTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Ada di WHMP Tabel 2.11 dengan kemungkinan 4 dan dampak 2 (skor 9), sehingga hasilnya tidak bergantung pada data laporan.
     */
    private const SATWA_TABEL = 'Burung Pecuk Padi Kecil';

    /**
     * Di luar Tabel 2.11: massa 8 dan kawanan 1 di config/whmp.php.
     */
    private const SATWA_ESTIMASI = 'Burung Elang Tikus';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'whms_risk.simulasi.minggu_per_tingkat_kemungkinan' => 2,
            'whms_risk.simulasi.maks_minggu_tunda' => 8,
        ]);
        foreach ([self::SATWA_TABEL, self::SATWA_ESTIMASI] as $nama) {
            JenisSatwa::query()->firstOrCreate(['nama' => $nama], ['kategori' => 'Burung']);
        }
    }

    public function test_tamu_dan_pegawai_tidak_bisa_membuka_simulasi(): void
    {
        $this->get(route('admin.simulasi-risiko'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => 'pegawai']))
            ->get(route('admin.simulasi-risiko'))
            ->assertRedirect(route('user.dashboard'));
    }

    public function test_tanpa_skenario_skor_sama_dengan_kondisi_sekarang(): void
    {
        $hasil = $this->simulasi(['satwa' => self::SATWA_TABEL])->assertOk()->viewData('hasil');

        $this->assertSame(9, $hasil['dasar']['skor']);
        $this->assertSame(9, $hasil['skenario']['skor']);
        $this->assertFalse($hasil['skenario']['dampak_dari_skenario']);
    }

    public function test_ukuran_tubuh_dan_kawanan_menghitung_ulang_dampak(): void
    {
        $response = $this->simulasi(['satwa' => self::SATWA_TABEL, 'massa' => 16, 'kawanan' => 4]);

        $skenario = $response->viewData('hasil')['skenario'];
        $this->assertSame(['kemungkinan' => 4, 'dampak' => 5, 'skor' => 24, 'kelas' => 'high'], array_intersect_key($skenario, array_flip(['kemungkinan', 'dampak', 'skor', 'kelas'])));
        $response->assertSee('Skor naik 15 poin, dari Low to Moderate menjadi High.');
    }

    public function test_nilai_yang_tidak_dipilih_memakai_nilai_satwa_atau_nilai_bawaan(): void
    {
        $estimasi = $this->simulasi(['satwa' => self::SATWA_ESTIMASI, 'kawanan' => 2])->viewData('hasil')['skenario'];
        $this->assertSame([8, 2, 4], [$estimasi['massa'], $estimasi['kawanan'], $estimasi['dampak']]);

        $tabel = $this->simulasi(['satwa' => self::SATWA_TABEL, 'kawanan' => 1])->viewData('hasil')['skenario'];
        $this->assertSame([8, 1, 3], [$tabel['massa'], $tabel['kawanan'], $tabel['dampak']]);
    }

    public function test_penundaan_potong_rumput_menaikkan_kemungkinan_sampai_batas_lima(): void
    {
        $hasil = $this->simulasi(['satwa' => self::SATWA_TABEL, 'tunda_minggu' => 8])->viewData('hasil');

        $this->assertSame(5, $hasil['skenario']['kemungkinan']);
        $this->assertSame(1, $hasil['skenario']['kenaikan_kemungkinan']);
        $this->assertSame(12, $hasil['skenario']['skor']);
        $this->assertSame([4, 4, 5, 5, 5, 5, 5, 5, 5], array_column($hasil['proyeksi'], 'kemungkinan'));
        $this->assertSame(range(0, 8), array_column($hasil['proyeksi'], 'minggu'));
    }

    public function test_skenario_di_luar_pilihan_ditolak(): void
    {
        $this->simulasi(['satwa' => 'Satwa Fiktif', 'massa' => 3, 'kawanan' => 8, 'tunda_minggu' => 9])
            ->assertSessionHasErrors([
                'satwa' => 'Jenis satwa tidak ada di katalog.',
                'massa' => 'Nilai massa tubuh tidak dikenal.',
                'kawanan' => 'Nilai ukuran kawanan tidak dikenal.',
                'tunda_minggu' => 'Penundaan maksimal 8 minggu.',
            ]);
    }

    /**
     * @param  array<string, string|int>  $parameter
     */
    private function simulasi(array $parameter): TestResponse
    {
        return $this->actingAs(User::factory()->admin()->create())->get(route('admin.simulasi-risiko', $parameter));
    }
}
