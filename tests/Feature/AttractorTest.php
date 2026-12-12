<?php

namespace Tests\Feature;

use App\Models\Attractor;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Master attractor (PRD v2.1 FR-8.1) dengan riwayat aktif per periode.
 */
class AttractorTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->travelTo('2031-04-01 09:00:00');
    }

    public function test_tamu_dan_pegawai_tidak_bisa_mengelola_attractor(): void
    {
        $attractor = Attractor::factory()->aktif('2031-01-01')->create(['foto' => 'uploads/attractor/uji.jpg']);
        Storage::disk('local')->put('uploads/attractor/uji.jpg', 'isi');

        $this->post(route('admin.attractor.store'), $this->isian())->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => 'pegawai']));
        $this->post(route('admin.attractor.store'), $this->isian())->assertRedirect(route('user.dashboard'));
        $this->patch(route('admin.attractor.toggle', $attractor))->assertRedirect(route('user.dashboard'));
        $this->get(route('admin.attractor.foto', $attractor))->assertRedirect(route('user.dashboard'));

        $this->assertDatabaseMissing('attractor', ['nama' => 'Tambak Uji']);
        $this->assertTrue($attractor->fresh()->sedangAktif());
    }

    public function test_admin_menambah_attractor_dengan_beberapa_grid(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.attractor.store'), $this->isian())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.attractor.index'));

        $attractor = Attractor::where('dicatat_oleh', $admin->id)->sole();
        $this->assertSame(['A-20', 'A-21'], $attractor->cakupan_grid);
        $this->assertSame('2031-01-10', $attractor->periodeTerakhir->aktif_sejak->toDateString());
        $this->assertTrue($attractor->sedangAktif());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function isianTidakValid(): array
    {
        return [
            'nama kosong' => [['nama' => ''], 'nama'],
            'jenis di luar daftar' => [['jenis' => 'mall'], 'jenis'],
            'tanpa grid' => [['cakupan_grid' => ' , '], 'cakupan_grid'],
            'grid di luar gridmap' => [['cakupan_grid' => 'A-1, Z-40'], 'cakupan_grid.1'],
            'aktif di masa depan' => [['aktif_sejak' => '2031-04-02'], 'aktif_sejak'],
            'nonaktif sebelum aktif' => [['nonaktif_sejak' => '2031-01-09'], 'nonaktif_sejak'],
        ];
    }

    /**
     * @param  array<string, mixed>  $perubahan
     */
    #[DataProvider('isianTidakValid')]
    public function test_isian_tidak_valid_ditolak(array $perubahan, string $kolom): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.attractor.store'), $this->isian($perubahan))
            ->assertSessionHasErrors($kolom);

        $this->assertDatabaseMissing('attractor', ['dicatat_oleh' => $admin->id]);
    }

    public function test_nonaktif_lalu_aktif_lagi_menyimpan_kedua_periode(): void
    {
        $attractor = Attractor::factory()->aktif('2031-01-01')->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->patch(route('admin.attractor.toggle', $attractor))->assertRedirect();
        $this->assertFalse($attractor->fresh()->sedangAktif());

        $this->travelTo('2031-05-01 09:00:00');
        $this->patch(route('admin.attractor.toggle', $attractor))->assertRedirect();

        $periods = $attractor->periode()->orderBy('id')->get()
            ->map(fn ($period): array => [$period->aktif_sejak->toDateString(), $period->nonaktif_sejak?->toDateString()])->all();
        $this->assertSame([['2031-01-01', '2031-04-01'], ['2031-05-01', null]], $periods);
        $this->assertTrue($attractor->fresh()->sedangAktif());
    }

    public function test_perubahan_tanggal_tidak_boleh_menimpa_periode_sebelumnya(): void
    {
        $attractor = Attractor::factory()->aktif('2031-01-01', '2031-02-01')->aktif('2031-03-01')->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->put(route('admin.attractor.update', $attractor), $this->isian(['aktif_sejak' => '2031-01-20']))
            ->assertSessionHasErrors('aktif_sejak');
        $this->put(route('admin.attractor.update', $attractor), $this->isian(['aktif_sejak' => '2031-02-15']))
            ->assertSessionHasNoErrors();

        $this->assertSame(['2031-01-01', '2031-02-15'], $attractor->periode()->orderBy('id')->get()
            ->map(fn ($period): string => $period->aktif_sejak->toDateString())->all());
    }

    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function rentang(): array
    {
        return [
            'sebelum aktif' => ['2030-12-01', '2030-12-31', false],
            'beririsan di awal' => ['2030-12-15', '2031-01-01', true],
            'hari terakhir aktif' => ['2031-01-31', '2031-02-10', true],
            'jeda antar periode' => ['2031-02-01', '2031-02-28', false],
            'periode yang masih aktif' => ['2031-06-01', '2031-06-30', true],
        ];
    }

    #[DataProvider('rentang')]
    public function test_attractor_aktif_dinilai_menurut_tanggal_yang_dilihat(string $from, string $to, bool $active): void
    {
        $attractor = Attractor::factory()->aktif('2031-01-01', '2031-02-01')->aktif('2031-03-01')->create();

        $found = Attractor::whereKey($attractor->id)
            ->aktifAntara(CarbonImmutable::parse($from), CarbonImmutable::parse($to))
            ->exists();

        $this->assertSame($active, $found);
    }

    public function test_foto_privat_diganti_dan_dihapus_bersama_attractor(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $this->post(route('admin.attractor.store'), $this->isian(['foto' => UploadedFile::fake()->image('a.jpg')]))->assertSessionHasNoErrors();
        $attractor = Attractor::where('dicatat_oleh', $admin->id)->sole();
        $old = $attractor->foto;
        $this->get(route('admin.attractor.foto', $attractor))->assertOk();

        $this->put(route('admin.attractor.update', $attractor), $this->isian(['foto' => UploadedFile::fake()->image('b.png')]))->assertSessionHasNoErrors();
        $new = $attractor->fresh()->foto;
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($new);

        $this->delete(route('admin.attractor.destroy', $attractor))->assertRedirect();
        Storage::disk('local')->assertMissing($new);
        $this->assertModelMissing($attractor);
        $this->assertDatabaseMissing('attractor_periode', ['attractor_id' => $attractor->id]);
    }

    public function test_berkas_bukan_gambar_ditolak(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.attractor.store'), $this->isian([
                'foto' => UploadedFile::fake()->createWithContent('foto.php', '<?php echo "uji unggah"; ?>'),
            ]))
            ->assertSessionHasErrors('foto');

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_daftar_dapat_disaring_menurut_status(): void
    {
        Attractor::factory()->aktif('2031-01-01')->create(['nama' => 'AA Kolam Uji Aktif']);
        Attractor::factory()->aktif('2031-01-01', '2031-02-01')->create(['nama' => 'AA Sawah Uji Selesai']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.attractor.index', ['status' => 'nonaktif']))
            ->assertOk()
            ->assertSee('AA Sawah Uji Selesai')
            ->assertDontSee('AA Kolam Uji Aktif');
    }

    /**
     * @param  array<string, mixed>  $perubahan
     * @return array<string, mixed>
     */
    private function isian(array $perubahan = []): array
    {
        return [
            'nama' => 'Tambak Uji',
            'jenis' => 'tambak',
            'cakupan_grid' => 'a20, A-21',
            'aktif_sejak' => '2031-01-10',
            ...$perubahan,
        ];
    }
}
